<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Command\AccessDenied;
use Campanella\Command\Actor;

final class ArticleTest extends SiteTestCase
{
    public function testTheNameIsMadeFromTheTitle(): void
    {
        $this->send('article create title="Árvíztűrő tükörfúrógép: 2026-os ŐSZI újdonság!"');
        $this->send('article create title="Hír"');
        $this->send('article create title="Hír"');
        $this->send('article create my-name title="Hír"');
        $this->send('article create title="' . str_repeat('hosszú ', 36) . '"');

        self::assertSame(
            [substr(str_repeat('hosszu-', 16), 0, 110), 'my-name', 'hir-2', 'hir', 'arvizturo-tukorfurogep-2026-os-oszi-ujdonsag'],
            array_column($this->send('article list')->outcome->rows, 'article'),
        );
    }

    public function testVisitorsSeeOnlyWhatIsPublished(): void
    {
        $this->site();
        $this->send('article create storm title="Vihar <1>" lead="Rövid" body="Első\n\nMásodik"');
        self::assertSame(404, $this->get('/news/storm')->getStatusCode());
        self::assertStringNotContainsString('Vihar', $this->html('/'));

        self::assertStringContainsString('Its address is /news/storm', $this->send('article publish storm')->outcome->message);
        $html = $this->html('/news/storm');
        self::assertStringContainsString('<title>Vihar &lt;1&gt; – ', $html);
        self::assertStringContainsString('<h1>Vihar &lt;1&gt;</h1>', $html);
        self::assertStringContainsString('<meta name="description" content="Rövid">', $html);
        self::assertStringContainsString('<p>Második</p>', $html);

        self::assertStringContainsString('Visitors still see revision 1', $this->send('article set storm title=Orkán')->outcome->message);
        self::assertStringContainsString('Vihar', $this->html('/news/storm'));
        self::assertSame('published, with a newer draft', $this->send('article list')->outcome->rows[0]['status']);
        $this->send('article publish storm');
        self::assertStringContainsString('<h1>Orkán</h1>', $this->html('/news/storm'));
        self::assertStringContainsString('<p>Második</p>', $this->html('/news/storm'));

        $this->send('article publish storm revision=1');
        self::assertStringContainsString('Vihar', $this->html('/news/storm'));
        $this->send('article unpublish storm');
        self::assertSame(404, $this->get('/news/storm')->getStatusCode());
        $this->send('undo');
        self::assertSame(200, $this->get('/news/storm')->getStatusCode());
    }

    public function testDangerousHtmlIsRemoved(): void
    {
        $this->site();
        $this->send('article create a title=A format=html body=\'<h2>B</h2><script>alert(1)</script><a href="javascript:alert(1)">c</a>\'');
        $this->send('article publish a');

        $html = $this->html('/news/a');
        self::assertStringContainsString('<h2>B</h2>', $html);
        self::assertStringNotContainsString('alert', $html);
    }

    public function testEarlierRevisionsCanBeRestored(): void
    {
        $this->send('article create a title=One body=x');
        $this->send('article set a title=Two');
        $this->send('article restore a 1');

        self::assertSame(['One', 'Two', 'One'], array_column($this->send('article revisions a')->outcome->rows, 'title'));
        self::assertSame("Two\n\nx", $this->send('article show a revision=2')->outcome->message);
        self::assertSame(3, $this->send('article show a')->outcome->rows[0]['revision']);
        $this->assertFails('article restore a 3', 'the newest one already');
        $this->assertFails('article restore a 9', 'has no revision 9');
        self::assertSame([], $this->send('article set a title=One')->changes);
    }

    public function testEveryStepCanBeUndoneAndRedone(): void
    {
        $lines = [
            'article create a title=One body=x', 'article set a title=Two', 'article publish a', 'article rename a b',
            'article set b lead=L', 'article publish b', 'article unpublish b', 'article remove b',
        ];
        $states = [$this->state()];
        foreach ($lines as $line) {
            $this->send($line);
            $states[] = $this->state();
        }

        for ($step = \count($lines) - 1; $step >= 0; --$step) {
            $this->send('undo');
            self::assertSame($states[$step], $this->state(), 'undo ' . $lines[$step]);
        }
        foreach ($lines as $step => $line) {
            $this->send('redo');
            self::assertSame($states[$step + 1], $this->state(), 'redo ' . $line);
        }
    }

    public function testAnOldEditCannotBeUndoneUnderALaterOne(): void
    {
        $this->send('article create a title=One body=x');
        $this->send('article set a title=Two');
        $this->send('article set a lead=L');

        $this->assertFails('undo 2', 'A later command changed the same thing');
        self::assertCount(3, $this->send('article revisions a')->outcome->rows);
    }

    public function testMistakesAreExplained(): void
    {
        $this->send('article create a title=A');
        $this->send('article create b title=B body=x');
        $this->send('article publish b');

        $this->assertFails('article create a title=A', 'already an article named "a"');
        $this->assertFails('article create Árvíz title=A', 'lowercase letters without accents');
        $this->assertFails('article create title=" "', 'The title must be 1 to 255');
        $this->assertFails('article create title="!!!"', 'No address can be made');
        $this->assertFails('article create c title=C format=word', 'Available: text, html.');
        $this->assertFails('article set a', 'at least one of');
        $this->assertFails('article set c title=C', 'There is no article named "c"');
        $this->assertFails('article publish a', 'The article is empty');
        $this->assertFails('article unpublish a', 'is not published');
        $this->assertFails('article remove b', 'article unpublish b');
        $this->assertFails('article rename a b', 'already an article named "b"');
        $this->assertFails('article list limit=0', 'between 1 and 200');
    }

    public function testAWriterCannotChangeWhatVisitorsSee(): void
    {
        $this->site();
        $this->send('article create a title=Public body=x');
        $this->send('article publish a');
        $publicPage = $this->html('/news/a');

        $writer = new Actor('ai', 'mcp', ['content.read', 'content.write', 'log.undo']);
        $this->kernel->commandBus()->dispatch($this->kernel->commands()->fromText('article set a title=Secret'), $writer);
        foreach (['article publish a', 'article unpublish a', 'article rename a c'] as $line) {
            try {
                $this->kernel->commandBus()->dispatch($this->kernel->commands()->fromText($line), $writer);
                self::fail($line . ' should have been refused.');
            } catch (AccessDenied) {
            }
        }
        self::assertSame($publicPage, $this->html('/news/a'));
        self::assertSame(['ai', 'console'], array_column($this->send('article revisions a')->outcome->rows, 'author'));
    }

    public function testNewsLists(): void
    {
        $this->site();
        $this->send('block create region=side type=list show=latest-news limit=1');
        foreach (['a', 'b', 'c', 'd'] as $day => $slug) {
            $this->send("article create $slug title=Title-$slug lead=Lead-$slug");
            if ($slug !== 'd') {
                $this->send('article publish ' . $slug);
                $this->connection->update('article', ['published_at' => \sprintf('2026-12-0%d 23:30:00', $day + 1)], ['slug' => $slug]);
            }
        }
        $this->send('config set site.timezone Europe/Budapest');
        $this->send('config set site.date-format "Y. m. d. H:i"');

        $html = $this->html('/');
        preg_match_all('/<a [^>]*href="([^"]+)">([^<]+)</', $html, $links);
        self::assertSame([['/news/c', '/news/b', '/news/c'], ['Title-c', 'Title-b', 'Title-c']], [$links[1], $links[2]]);
        self::assertSame(1, substr_count($html, 'Lead-c'));
        self::assertStringContainsString('datetime="2026-12-03T23:30:00+00:00">2026. 12. 04. 00:30</time>', $html);

        // Publishing a correction keeps the place in the list.
        $this->send('article set b title=Corrected');
        $this->send('article publish b');
        self::assertMatchesRegularExpression('/Title-c.*Corrected/s', $this->html('/'));

        $this->send('route unbind /news/{slug}');
        self::assertStringNotContainsString('<a ', $this->html('/'));
        self::assertStringContainsString('Title-c', $this->html('/'));
    }

    public function testBindings(): void
    {
        $this->site();
        self::assertSame(
            ['latest-news limit=2', 'article'],
            array_column($this->send('route list')->outcome->rows, 'shows'),
        );
        $this->send('layout create plain');
        $this->send('layout plain add-region main');
        $this->send('route create /plain layout=plain');
        $this->send('route create /{a}/{slug} layout=home');

        $this->assertFails('route bind /plain show=latest-news', 'has no place for the content');
        $this->assertFails('route set / layout=plain', 'has no place for the content');
        $this->assertFails('route bind / show=article', 'needs the variable {slug} and no other');
        $this->assertFails('route bind /{a}/{slug} show=article', 'needs the variable {slug} and no other');
        $this->assertFails('route bind / show=weather', 'Available: article, latest-news, tag.');
        $this->assertFails('route bind / show=latest-news limit=101', 'between 1 and 100');
        $this->assertFails('route bind /news/{slug} show=article limit=1', 'Only a list');
        $this->assertFails('route bind /missing show=latest-news', 'There is no route for /missing');
        $this->assertFails('block remove 1', '/ needs this block');
        $this->assertFails('block set 1 content=x', 'help route.bind');
        $this->assertFails('block create layout=home region=side type=content', 'already has a content block');
        $this->assertFails('block create layout=home region=side type=content limit=1', 'has no "limit"');
        $this->assertFails('block create region=side type=text', 'needs "content"');
        $this->assertFails('block create region=side type=text content=x show=latest-news', 'has no "show"');
        $this->assertFails('block create region=side type=list show=article', 'can only show latest-news');

        $this->send('block create region=side type=list show=latest-news');
        $this->send('block set 2 show=latest-news limit=3');
        self::assertSame('latest-news limit=3', $this->send('layout show home')->outcome->rows[1]['content']);

        $this->send('route unbind /');
        $this->send('route unbind /news/{slug}');
        $this->send('block remove 1');
    }

    public function testSettingsForDates(): void
    {
        $this->assertFails('config set site.timezone Mars/Base', 'Europe/Budapest');
        $this->assertFails('config set site.date-format ""', 'letters of PHP');
    }

    private function site(): void
    {
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('layout home add-region side');
        $this->send('block create region=main type=content');
        $this->send('route create / layout=home');
        $this->send('route create /news/{slug} layout=home');
        $this->send('route bind / show=latest-news limit=2');
        $this->send('route bind /news/{slug} show=article');
    }

    /**
     * @return list<list<array<string, mixed>>>
     */
    private function state(): array
    {
        return [
            $this->connection->fetchAllAssociative('SELECT * FROM article ORDER BY id'),
            $this->connection->fetchAllAssociative('SELECT * FROM article_revision ORDER BY id'),
        ];
    }
}
