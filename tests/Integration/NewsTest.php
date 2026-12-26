<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Command\Actor;
use Campanella\Command\Execution;
use Campanella\Console\NewsReceiveCommand;
use Campanella\Core\Kernel;
use Campanella\News\Inbox;
use Campanella\News\Sources;
use Campanella\Site\Settings;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class NewsTest extends SiteTestCase
{
    /** @var array<string, MockResponse> what the web answers, by address */
    private array $web = [];
    /** @var list<array{string, list<string>}> addresses and headers */
    private array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();
        $http = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            /** @var array{headers: list<string>} $options */
            $this->requests[] = [$url, $options['headers']];

            return $this->web[$url] ?? new MockResponse('', ['http_code' => 404]);
        });
        $this->kernel = new Kernel(\dirname(__DIR__, 2), self::configuration(), $http);
    }

    public function testAFeedIsFetchedWhenItsTimeHasCome(): void
    {
        $this->send('source create a type=feed address=https://a.example/rss title="A Lap" minutes=30');
        $this->web['https://a.example/rss'] = self::feed(['Első hír' => 'https://a.example/1', 'Második hír' => 'https://a.example/2'], ['ETag' => '"v1"']);

        self::assertSame("a: 2 items, 2 of them new\n", $this->fetch());
        self::assertSame('', $this->fetch());
        self::assertSame(['Második hír', 'Első hír'], array_column($this->news(), 'title'));
        self::assertSame(['working', 2], $this->only($this->send('source list'), 'status', 'new'));

        $this->connection->executeStatement('UPDATE source_state SET tried_at = tried_at - INTERVAL 30 MINUTE');
        $this->web['https://a.example/rss'] = new MockResponse('', ['http_code' => 304]);
        self::assertSame("a: nothing has changed\n", $this->fetch());
        self::assertContains('If-None-Match: "v1"', $this->requests[1][1]);

        // Another address starts from the beginning.
        $this->send('source set a address=https://a.example/atom');
        $this->web['https://a.example/atom'] = self::feed(['Első hír javítva' => 'https://a.example/1', 'Harmadik hír' => 'https://a.example/3']);
        self::assertSame("a: 2 items, 1 of them new\n", $this->fetch());
        self::assertNotContains('If-None-Match: "v1"', $this->requests[2][1]);
        self::assertSame(['Harmadik hír', 'Második hír', 'Első hír javítva'], array_column($this->news(), 'title'));
        self::assertNotSame('', $this->send('news show 1')->outcome->rows[0]['corrected_utc']);
    }

    public function testAWebPage(): void
    {
        $this->send('source create a type=page address=https://a.example/office');
        $this->send('source create b type=page address=https://a.example/news fields="link=/news/{slug}"');
        self::assertSame(60, $this->send('source show a')->outcome->rows[0]['minutes']);
        $this->web['https://a.example/robots.txt'] = new MockResponse("User-agent: *\nDisallow: /api");
        $this->web['https://a.example/office'] = new MockResponse('<a href="/news/elso"><h2>Az első hír címe</h2>' . gmdate('Y. m. d.') . '</a>');
        $this->web['https://a.example/news'] = new MockResponse('<script type="application/json">'
            . json_encode(['data' => [['name' => 'Az első hír', 'slug' => 'elso', 'date' => gmdate('Y-m-d')], ['name' => 'Második', 'slug' => 'masodik', 'date' => '']]]) . '</script>');

        self::assertSame("a: 1 items, 1 of them new\nb: 2 items, 2 of them new\n", $this->fetch());
        self::assertSame(['https://a.example/robots.txt', 'https://a.example/office', 'https://a.example/news'], array_column($this->requests, 0));
        // The same address is the same news.
        self::assertCount(2, $this->news());
    }

    public function testAPageThatRobotsShallNotRead(): void
    {
        $this->send('source create a type=page address=https://a.example/api/news');
        $this->web['https://a.example/robots.txt'] = new MockResponse("User-agent: *\nDisallow: /api");
        self::assertStringContainsString('robots.txt', $this->fetch());
        self::assertCount(1, $this->requests);

        // Nobody knows what is allowed while the site has a problem.
        $this->web['https://a.example/robots.txt'] = new MockResponse('', ['http_code' => 503]);
        $this->send('source set a address=https://a.example/news');
        self::assertStringContainsString('left alone for now', $this->fetch());
        self::assertCount(2, $this->requests);
    }

    public function testABrokenSourceIsTriedLessAndLessOften(): void
    {
        $this->send('source create a type=feed address=https://a.example/rss');
        $this->send('source create b type=feed address=https://b.example/rss');
        $this->web['https://b.example/rss'] = self::feed(['Hír' => 'https://b.example/1']);

        self::assertStringContainsString("a: FAILED: The server answered with the status 404.\nb: 1 items", $this->fetch());
        $this->assertFetchedAfter('40 MINUTE', false);
        $this->assertFetchedAfter('60 MINUTE', true);
        $this->assertFetchedAfter('70 MINUTE', false);
        $this->connection->executeStatement("UPDATE source_state SET failures = 60 WHERE source = 'a'");
        $this->assertFetchedAfter('24 HOUR', true);
        self::assertStringContainsString('status 404', (string) $this->send('source show a')->outcome->rows[0]['status']);

        $this->send('source pause a');
        $this->assertFetchedAfter('3 DAY', false);
        $this->send('source resume a');
        $this->assertFetchedAfter('3 DAY', true);
        self::assertSame(1, $this->tester('news:fetch')->execute(['source' => 'a']));
        $this->send('source remove a');
        self::assertSame('', $this->fetch());
    }

    public function testDuplicates(): void
    {
        foreach (['a', 'b', 'c'] as $name) {
            $this->send("source create $name type=feed address=https://$name.example/rss");
        }
        $this->web['https://a.example/rss'] = self::feed(['Hóvihar miatt leállt a vonatközlekedés északon' => 'https://a.example/1?utm_source=rss', 'Időjárás: esős nap várható az országban' => 'https://a.example/2']);
        $this->web['https://b.example/rss'] = self::feed(['Átvettük egy másik laptól' => 'http://www.a.example/1', 'HÓVIHAR MIATT leállt a vonatközlekedés északon!' => 'https://b.example/2']);
        $this->web['https://c.example/rss'] = self::feed(['Időjárás: esős nap várható az országban' => 'https://c.example/1', 'Hóvihar miatt leállt a vonatközlekedés északon' => 'https://c.example/2']);
        $this->fetch();

        self::assertSame([[2, 1], [1, 3]], array_map(static fn(array $row): array => [$row['news'], $row['duplicates']], $this->news()));
        self::assertSame('3 (b), 4 (b), 6 (c)', $this->send('news show 1')->outcome->rows[0]['told_also_by']);
        self::assertSame('duplicate of 1', $this->send('news show 4')->outcome->rows[0]['status']);

        // The same title every day from one source is a new item.
        $this->web['https://a.example/rss'] = self::feed(['Időjárás: esős nap várható az országban' => 'https://a.example/3']);
        $this->tester('news:fetch')->execute(['source' => 'a']);
        self::assertSame('new', $this->send('news show 7')->outcome->rows[0]['status']);

        $this->send('news separate 4');
        self::assertContains(4, array_column($this->news(), 'news'));
        $this->send('news merge 1 7');
        self::assertSame(3, $this->news()[0]['duplicates']);
        $this->send('undo');
        $this->assertFails('news merge 1 3', 'is a duplicate itself');
        $this->assertFails('news merge 1 1', 'of itself');
        $this->assertFails('news separate 7', 'is not a duplicate');
    }

    public function testDecisions(): void
    {
        $this->arrive('Egyes hír', 'Kettes hír', 'Hármas hír 100%');

        $this->send('news dismiss "1, 2"');
        self::assertSame([3], array_column($this->news(), 'news'));
        self::assertSame([2, 1], array_column($this->news('status=dismissed'), 'news'));
        $this->send('news restore 2');
        self::assertSame([3, 2], array_column($this->news(), 'news'));
        $this->send('undo');
        self::assertSame([3], array_column($this->news(), 'news'));

        self::assertSame([3], array_column($this->news('status=all search="100% HÁRMAS"'), 'news'));
        self::assertSame([], $this->news('status=all search=%x%'));
        self::assertSame([2], array_column($this->news('status=all before=3 limit=1 source=hook'), 'news'));
        $this->assertFails('news list source=nothing', 'There is no source named');
        $this->assertFails('news list status=old', 'Available: new, used');
        $this->assertFails('news dismiss 1,x', '"x" is not a number');
        $this->assertFails('news dismiss "1 99"', 'There is no news number 99');
    }

    public function testAnArticleNamesItsSources(): void
    {
        $this->site();
        $this->arrive('Eredeti <cím>', 'Másik');
        $this->send('source set hook title="A Lap"');
        $this->send('article create a title=Cikk lead=L sources="1 https://www.b.example/2"');
        $this->send('article publish a');

        $html = $this->html('/news/a');
        self::assertStringContainsString('<a href="https://hook.example/0" rel="noopener">A Lap: Eredeti &lt;cím&gt;</a>', $html);
        self::assertStringContainsString('<a href="https://www.b.example/2" rel="noopener">b.example</a>', $html);
        self::assertStringContainsString('Források', $html);
        self::assertStringNotContainsString('ai-label', $html);
        self::assertSame([2], array_column($this->news(), 'news'));
        self::assertSame(['used in a'], array_column($this->news('status=used'), 'status'));

        // Old news goes, but the article and its next revision still know where it came from.
        $this->connection->executeStatement('DELETE FROM news WHERE id = 1');
        $this->send('article set a sources="https://hook.example/0"');
        self::assertSame('A Lap https://hook.example/0', $this->send('article show a')->outcome->rows[0]['sources']);
        $this->send('article set a sources=""');
        self::assertSame('', $this->send('article show a')->outcome->rows[0]['sources']);
        self::assertStringContainsString('b.example', $this->html('/news/a'));

        $this->assertFails('article create title=B sources=javascript:alert(1)', 'neither a number');
        $this->assertFails('article create title=B sources=99', 'There is no news number 99');
        $this->assertFails('article create title=B sources=2', '"news.read"', new Actor('x', 'web', ['content.write']));
    }

    public function testRemovingAnArticleFreesItsNews(): void
    {
        $this->arrive('Hír');
        $this->send('article create a title=A sources=1');
        self::assertSame([], $this->news());
        $this->send('article remove a');
        self::assertCount(1, $this->news());
        $this->send('undo');
        self::assertSame([], $this->news());
        $this->send('undo 2');
        self::assertCount(1, $this->news());
    }

    public function testVisitorsSeeWhatAnAiWrote(): void
    {
        $this->site();
        $ai = new Actor('claude', Actor::MCP, null, isAi: true);
        $this->send('article create a title=A lead=L', $ai);
        $this->send('article publish a');
        self::assertStringContainsString('Ezt a cikket mesterséges intelligencia írta.', $this->html('/news/a'));
        self::assertStringContainsString('>MI</abbr>', $this->html('/'));

        // An AI user cannot take the label off, not even with the help of a revision by a person.
        $this->assertFails('article set a ai=none', 'An AI user cannot call this text ai=none', $ai);
        $this->assertFails('article create title=B ai=assisted', 'An AI user cannot', $ai);
        $this->assertFails('article set a ai=some', 'none, assisted, generated');
        $this->send('article set a lead=M');
        self::assertSame('generated', $this->share());
        $this->send('article set a ai=none');
        self::assertSame('none', $this->share());
        $this->send('article set a format=text sources=https://a.example/1', $ai);
        self::assertSame('none', $this->share());
        $this->send('article set a lead=N', $ai);
        self::assertSame('assisted', $this->share());
        $this->send('article restore a 1');
        self::assertSame('generated', $this->share());

        $this->send('article publish a revision=5');
        self::assertStringContainsString('segítségével', $this->html('/news/a'));
        $this->send('config set site.language de');
        self::assertStringContainsString('with the help of artificial intelligence', $this->html('/news/a'));
    }

    public function testKeysAreNeitherLoggedNorSentElsewhere(): void
    {
        $this->assertFails('source create a type=json address="http://a.example/?k={key}"', 'starts with https://');
        $this->send('source create a type=json address="https://a.example/news?key={key}" fields="items=r.l"');
        self::assertStringContainsString('There is no key for a.example', $this->fetch());

        $key = $this->tester('source:key');
        $key->setInputs(['s3cr/t']);
        self::assertSame(0, $key->execute(['source' => 'a']));
        $this->web['https://a.example/news?key=s3cr%2Ft'] = new MockResponse('{"r":{"l":[{"title":"Hír"}]}}');
        $this->tester('news:fetch')->execute(['source' => 'a']);
        self::assertCount(1, $this->news());

        $this->web['https://a.example/news?key=s3cr%2Ft'] = new MockResponse('', ['error' => 'No route to https://a.example/news?key=s3cr%2Ft']);
        $this->tester('news:fetch')->execute(['source' => 'a']);
        self::assertStringContainsString('key=***', (string) $this->send('source show a')->outcome->rows[0]['status']);

        $this->send('source set a address=https://evil.example/ header="X-Key: {key}"');
        self::assertStringContainsString('There is no key for evil.example', $this->fetch());
        $this->send('source set a address=https://a.example/two');
        $this->web['https://a.example/two'] = new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location' => 'https://evil.example/']]);
        self::assertStringContainsString('status 302', $this->fetch());
        self::assertSame('https://a.example/two', $this->requests[\count($this->requests) - 1][0]);
        self::assertContains('X-Key: s3cr/t', $this->requests[\count($this->requests) - 1][1]);
        self::assertSame(0, $this->connection->fetchOne("SELECT COUNT(*) FROM command_log WHERE CONCAT_WS(' ', arguments, message, changes) LIKE '%s3cr%'"));
    }

    public function testAWebhook(): void
    {
        $this->send('source create hook type=webhook');
        self::assertSame(401, $this->post('hook', 'guess', '{}')->getStatusCode());
        $key = $this->webhookKey();

        $response = $this->post('hook', $key, '{"title":"Hír","url":"https://a.example/1","text":"<b>Szöveg</b>"}');
        self::assertSame([202, '{"received":1,"new":1}'], [$response->getStatusCode(), $response->getContent()]);
        self::assertSame('{"received":1,"new":0}', $this->post('hook', $key, '{"title":"Hír","url":"https://a.example/1"}')->getContent());
        self::assertSame(422, $this->post('hook', $key, 'nothing')->getStatusCode());
        self::assertSame(401, $this->post('hook', 'guess', '{}')->getStatusCode());
        self::assertSame(401, $this->post('other', $key, '{}')->getStatusCode());
        self::assertSame(401, $this->post('../hook', $key, '{}')->getStatusCode());
        self::assertSame(413, $this->post('hook', $key, str_repeat(' ', 1024 * 1024 + 1))->getStatusCode());
        self::assertSame(405, $this->kernel->frontController()->handle(Request::create('https://localhost/hooks/hook'))->getStatusCode());
        self::assertSame(403, $this->kernel->frontController()->handle(Request::create('http://localhost/hooks/hook', 'POST'))->getStatusCode());

        $this->send('source pause hook');
        self::assertSame(409, $this->post('hook', $key, '{"title":"Hír"}')->getStatusCode());
        $this->send('source resume hook');
        $this->webhookKey();
        self::assertSame(401, $this->post('hook', $key, '{"title":"Hír"}')->getStatusCode());
        $this->assertFails('route create /hooks/a layout=home', 'reserved');
        $this->assertFails('source set hook address=https://a.example', 'has no address');
        $this->assertFails('source set hook minutes=20', 'has no "minutes"');
    }

    public function testLetters(): void
    {
        $this->send('source create mail type=mail address=News@a.example');
        self::assertSame([0, ''], $this->letter("From: x@evil.example\r\nSubject: Hír\r\n\r\nSzöveg"));
        self::assertSame([], $this->news());
        self::assertStringContainsString('"x@evil.example" was refused', (string) $this->send('source show mail')->outcome->rows[0]['status']);

        $letter = "From: news@a.example\r\nMessage-ID: <1@a>\r\nSubject: Hír\r\nContent-Type: text/plain; charset=utf-8\r\n\r\nSzöveg";
        self::assertSame([0, 0], [$this->letter($letter)[0], $this->letter($letter)[0]]);
        self::assertSame(['Hír'], array_column($this->news(), 'title'));
        self::assertSame("[1] Hír\n\nSzöveg", $this->send('news show 1')->outcome->message);
        $this->send('article create a title=A sources=1');
        self::assertSame('mail', $this->send('article show a')->outcome->rows[0]['sources']);

        $this->send('source remove mail');
        self::assertSame([0, ''], $this->letter("From: news@a.example\r\n\r\nx"));
        self::assertSame(1, $this->tester('source:key')->execute(['source' => 'mail']));
        $this->connection->executeStatement('DROP TABLE source_key');
        $this->connection->executeStatement('DROP TABLE source_state');
        $this->connection->executeStatement('DROP TABLE source');
        $log = ini_set('error_log', '/dev/null');
        self::assertSame([75, ''], $this->letter("From: news@a.example\r\n\r\nx"));
        ini_set('error_log', (string) $log);
    }

    public function testOldNewsIsRemoved(): void
    {
        $this->arrive('Régi', 'Új');
        $this->connection->executeStatement('UPDATE news SET seen_at = seen_at - INTERVAL 8 DAY WHERE id = 1');
        $this->fetch();
        self::assertCount(2, $this->news());
        $this->send('config set news.keep-days 7');
        $this->fetch();
        self::assertSame(['Új'], array_column($this->news(), 'title'));
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM news_state'));
        $this->assertFails('config set news.keep-days 3', '7 to 9999');

        $this->post('hook', $this->webhookKey(), (string) json_encode(['title' => 'Tavalyi', 'date' => gmdate('c', time() - 9 * 86400)]));
        self::assertCount(1, $this->news());
    }

    public function testMistakesAreExplained(): void
    {
        foreach ([
            'source create a type=telex' => 'Available: feed, json, page, mail, webhook.',
            'source create a type=feed' => 'needs "address"',
            'source create a type=feed address=https://localhost/rss' => 'name of a public site',
            'source create a type=feed address=https://10.0.0.1/rss' => 'name of a public site',
            'source create a type=feed address=https://me:pw@a.example/rss' => 'name of a public site',
            'source create a type=feed address=file:///etc/passwd' => 'name of a public site',
            'source create a type=feed address=https://a.example minutes=5' => 'between 10 and 1440',
            'source create a type=feed address=https://a.example fields=title=x' => 'has no "fields"',
            'source create a type=json address=https://a.example fields=name=x' => 'Parts: items, id, title',
            'source create a type=json address=https://a.example header="Host: b.example"' => 'The header is a line',
            'source create a type=json address=https://a.example header="A: b\nC: d"' => 'The header is a line',
            'source create a type=page address=https://a.example fields=title=x' => 'which links are news',
            'source create a type=page address=https://a.example fields=link=/news' => 'which links are news',
            'source create a type=page address=https://a.example fields="link=/n/* title=x"' => 'there is only "link"',
            'source create a type=page address=https://a.example fields="link=/n/{slug} items=x"' => 'there is only "link"',
            'source create a type=json address=https://a.example fields=link=/news/*' => 'needs a part of the item',
            'source create a type=mail address=example' => 'that of the sender',
            'source show a' => 'There is no source named "a"',
        ] as $line => $message) {
            $this->assertFails($line, $message);
        }
        $this->send('source create a type=feed address=https://a.example');
        $this->assertFails('source create a type=feed address=https://a.example', 'already exists');
        $this->assertFails('source set a', 'at least one of');
        $this->send('source remove a');
        $this->send('undo');
        self::assertCount(1, $this->send('source list')->outcome->rows);
    }

    /**
     * @phpstan-impure
     */
    private function assertFetchedAfter(string $time, bool $expected): void
    {
        $this->connection->executeStatement('UPDATE source_state SET tried_at = UTC_TIMESTAMP() - INTERVAL ' . $time . " WHERE source = 'a'");
        $this->connection->executeStatement("UPDATE source_state SET tried_at = UTC_TIMESTAMP() WHERE source = 'b'");
        self::assertSame($expected, str_starts_with($this->fetch(), 'a: '), $time);
    }

    /**
     * @phpstan-impure
     */
    private function fetch(): string
    {
        $tester = $this->tester('news:fetch');
        self::assertSame(0, $tester->execute([]));

        return $tester->getDisplay();
    }

    private function tester(string $command): CommandTester
    {
        return new CommandTester($this->kernel->console()->find($command));
    }

    /**
     * @return array{int, string} the exit code and the output
     *
     * @phpstan-impure
     */
    private function letter(string $letter): array
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, $letter);
        rewind($stream);
        $tester = new CommandTester(new NewsReceiveCommand(new Sources($this->connection), new Inbox($this->connection, new Settings($this->connection)), $stream));

        return [$tester->execute(['source' => 'mail']), $tester->getDisplay()];
    }

    /**
     * Brings news through a webhook named "hook".
     */
    private function arrive(string ...$titles): void
    {
        $this->send('source create hook type=webhook');
        $items = [];
        foreach ($titles as $number => $title) {
            $items[] = ['title' => htmlspecialchars($title), 'url' => 'https://hook.example/' . $number];
        }
        self::assertSame(202, $this->post('hook', $this->webhookKey(), (string) json_encode($items))->getStatusCode());
    }

    private function webhookKey(): string
    {
        $tester = $this->tester('source:key');
        self::assertSame(0, $tester->execute(['source' => 'hook']));
        self::assertSame(1, preg_match('/Bearer (\S{43})\s/', $tester->getDisplay(), $match));

        return $match[1] ?? '';
    }

    private function post(string $source, string $key, string $body): Response
    {
        return $this->kernel->frontController()->handle(Request::create(
            'https://localhost/hooks/' . $source,
            'POST',
            server: ['HTTP_AUTHORIZATION' => 'Bearer ' . $key, 'CONTENT_TYPE' => 'application/json'],
            content: $body,
        ));
    }

    /**
     * @return list<array<string, string|int>>
     *
     * @phpstan-impure
     */
    private function news(string $filter = ''): array
    {
        return $this->send('news list ' . $filter)->outcome->rows;
    }

    /**
     * @return list<string|int>
     */
    private function only(Execution $execution, string ...$columns): array
    {
        self::assertCount(1, $execution->outcome->rows);

        return array_map(static fn(string $column): string|int => $execution->outcome->rows[0][$column], array_values($columns));
    }

    /**
     * @phpstan-impure
     */
    private function share(): string|int
    {
        return $this->send('article show a')->outcome->rows[0]['ai'];
    }

    /**
     * @param array<string, string> $items   links by title
     * @param array<string, string> $headers
     */
    private static function feed(array $items, array $headers = []): MockResponse
    {
        $xml = '';
        foreach ($items as $title => $link) {
            $xml .= '<item><title>' . $title . '</title><link>' . htmlspecialchars($link) . '</link></item>';
        }

        return new MockResponse('<rss><channel>' . $xml . '</channel></rss>', ['response_headers' => ['Content-Type' => 'application/rss+xml; charset=utf-8', ...$headers]]);
    }

    private function site(): void
    {
        $this->send('config set site.language hu');
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('block create region=main type=content');
        $this->send('route create / layout=home');
        $this->send('route create /news/{slug} layout=home');
        $this->send('route bind / show=latest-news');
        $this->send('route bind /news/{slug} show=article');
    }
}
