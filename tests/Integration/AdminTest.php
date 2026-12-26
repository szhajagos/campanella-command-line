<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Access\Passwords;
use Campanella\Access\Roles;
use Campanella\Access\Sessions;
use Campanella\Access\Users;
use Campanella\Command\CommandError;
use Campanella\Console\PasswordCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminTest extends SiteTestCase
{
    private const string PASSWORD = 'correct horse battery';
    private const string COOKIE = '__Host-campanella';

    protected function setUp(): void
    {
        parent::setUp();
        $this->send('user create anna');
        $this->send('user create bela');
        foreach (['anna', 'bela'] as $name) {
            $this->passwords()->set($this->users()->get($name), self::PASSWORD);
        }
    }

    public function testSigningInAndOut(): void
    {
        self::assertSame('/admin/sign-in', $this->request('/admin')->headers->get('Location'));

        $response = $this->signIn('Anna ');
        self::assertSame([303, '/admin'], [$response->getStatusCode(), $response->headers->get('Location')]);
        $cookie = $response->headers->getCookies()[0];
        self::assertSame([self::COOKIE, true, true, 'lax', '/', null], [
            $cookie->getName(), $cookie->isSecure(), $cookie->isHttpOnly(), $cookie->getSameSite(), $cookie->getPath(), $cookie->getDomain(),
        ]);
        $token = (string) $cookie->getValue();
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM user_session WHERE token_hash = ?', $token));

        $page = $this->request('/admin', $token);
        self::assertSame(200, $page->getStatusCode());
        self::assertStringContainsString('Sign out anna', (string) $page->getContent());
        self::assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));

        self::assertSame(303, $this->request('/admin/sign-out', $token, [])->getStatusCode());
        self::assertSame(303, $this->request('/admin', $token)->getStatusCode());
    }

    public function testWrongNamesAndPasswordsLookTheSame(): void
    {
        $this->send('user block bela');
        $this->send('user create csaba');

        $bodies = [];
        foreach ([['anna', 'wrong'], ['nobody', self::PASSWORD], ['bela', self::PASSWORD], ['csaba', '']] as [$name, $password]) {
            $response = $this->signIn($name, $password);
            self::assertSame(422, $response->getStatusCode());
            $bodies[] = str_replace($name, '', (string) $response->getContent());
        }
        self::assertCount(1, array_unique($bodies));
    }

    public function testGuessingIsStopped(): void
    {
        for ($attempt = 0; $attempt < 10; ++$attempt) {
            self::assertSame(422, $this->signIn('anna', 'wrong', '2001:db8::' . $attempt)->getStatusCode());
        }
        self::assertSame(429, $this->signIn('anna', self::PASSWORD, '2001:db8::ffff')->getStatusCode());
        self::assertSame(303, $this->signIn('anna', self::PASSWORD, '192.0.2.1')->getStatusCode());

        $this->connection->executeStatement('UPDATE sign_in_attempt SET attempted_at = attempted_at - INTERVAL 16 MINUTE');
        self::assertSame(303, $this->signIn('anna', self::PASSWORD, '2001:db8::1')->getStatusCode());
    }

    public function testManyComputersCannotGuessForOneName(): void
    {
        $this->connection->executeStatement(
            "INSERT INTO sign_in_attempt (attempted_at, name, network) SELECT UTC_TIMESTAMP(), 'anna', CONCAT('10.0.0.', seq) FROM seq_1_to_100",
        );
        self::assertSame(429, $this->signIn('anna')->getStatusCode());
        self::assertSame(303, $this->signIn('bela')->getStatusCode());
    }

    public function testRequestsOfOtherSitesAreRefused(): void
    {
        $token = $this->token('anna');
        $line = ['input' => 'config set site.name Hacked'];

        self::assertSame(403, $this->request('/admin/console', $token, [...$line, 'form_token' => 'guess'])->getStatusCode());
        self::assertSame(403, $this->request('/admin/console', $token, $line, ['HTTP_SEC_FETCH_SITE' => 'cross-site'])->getStatusCode());
        self::assertSame(403, $this->request('/admin/console', $token, $line, ['HTTP_ORIGIN' => 'https://evil.example'])->getStatusCode());
        self::assertSame(403, $this->request('/admin/sign-in', '', ['name' => 'anna', 'password' => self::PASSWORD], ['HTTP_ORIGIN' => 'null'])->getStatusCode());
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM setting'));
    }

    public function testTheAdminAreaNeedsHttps(): void
    {
        $response = $this->kernel->frontController()->handle(Request::create('http://localhost/admin/sign-in'));

        self::assertSame(403, $response->getStatusCode());
    }

    public function testOtherAddresses(): void
    {
        self::assertSame(404, $this->request('/admin/missing')->getStatusCode());
        self::assertSame(404, $this->request('/administrator')->getStatusCode());
        self::assertSame(405, $this->kernel->frontController()->handle(Request::create('https://localhost/admin', 'DELETE'))->getStatusCode());
        self::assertSame(400, $this->request('/admin/sign-in', '', ['name' => ['a'], 'password' => 'b'])->getStatusCode());
    }

    public function testTheConsoleRunsCommands(): void
    {
        $token = $this->token('anna');

        self::assertStringContainsString('site.name is now &quot;&lt;b&gt;Bell&quot;', $this->console($token, 'config set site.name "<b>Bell"'));
        self::assertSame(['anna', 1, 'web'], $this->connection->fetchNumeric('SELECT actor, user_id, source FROM command_log ORDER BY id DESC LIMIT 1'));
        self::assertStringContainsString('<td>site.name</td>', $this->console($token, 'config list'));
        self::assertStringContainsString('Unknown command: nonsense', $this->console($token, 'nonsense', code: 422));

        $dryRun = $this->console($token, 'config reset site.name', ['dry-run' => '1']);
        self::assertStringContainsString('nothing was changed', $dryRun);
        self::assertStringContainsString('delete setting site.name', $dryRun);
        self::assertSame(1, $this->number('SELECT COUNT(*) FROM setting'));

        self::assertStringContainsString('Line 2', $this->console($token, "layout create a\nlayout create a", code: 422));
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM layout'));
        $this->console($token, "layout create a\r\nlayout a add-region main");
        $this->console($token, 'undo');
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM layout'));
    }

    public function testTheConsoleWorksWithoutScripts(): void
    {
        $token = $this->token('anna');
        $response = $this->request('/admin/console', $token, ['input' => 'config list']);

        self::assertStringContainsString('<textarea', (string) $response->getContent());
        self::assertStringContainsString('<td>site.name</td>', (string) $response->getContent());
    }

    public function testTheConsoleObeysPermissionsAtOnce(): void
    {
        $token = $this->token('bela');
        self::assertStringContainsString('config.edit', $this->console($token, 'config set site.name X', code: 422));

        $this->send('role create chief');
        $this->send('role chief grant config.edit');
        $this->send('user bela add-role chief');
        $this->console($token, 'config set site.name X');

        $this->send('user block bela');
        self::assertStringContainsString('not signed in any more', $this->console($token, 'help', code: 401));
        $this->send('user unblock bela');
        self::assertStringContainsString('not signed in any more', $this->console($token, 'help', code: 401));
    }

    public function testTheOverviewShowsWhatIsOnTheSite(): void
    {
        $token = $this->token('anna');
        $empty = $this->overview($token);
        foreach (['Nothing waits for approval', 'no articles yet', 'no front page yet', 'no menus yet'] as $text) {
            self::assertStringContainsString($text, $empty);
        }

        $this->send('article create bell title="<b>Bell"');
        $this->send('article create snow title="First snow" body=White');
        $this->send('menu create main');
        $this->send('menu main add-item label=Start address=/');
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('block create layout=home region=main type=content');
        $this->send('route create /news/{slug} layout=home');
        $this->send('route bind /news/{slug} show=article');
        $this->send('article publish snow');

        $page = $this->overview($token);
        self::assertStringContainsString('&lt;b&gt;Bell', $page);
        self::assertStringContainsString('2 in total, 1 published', $page);
        self::assertStringContainsString('href="/news/snow"', $page);
        self::assertStringNotContainsString('href="/news/bell"', $page);
        self::assertStringContainsString('/news/{slug}', $page);
        self::assertStringContainsString('no front page yet', $page);
        self::assertStringContainsString('<a href="/">Start</a>', $page);

        // The buttons run a command in the console.
        self::assertStringContainsString('value="article show bell"', $page);
        $response = $this->request('/admin/console', $token, ['input' => 'article show bell']);
        self::assertStringContainsString('<td>draft</td>', (string) $response->getContent());

        $this->send('route create / layout=home');
        self::assertStringNotContainsString('no front page yet', $this->overview($token));
        self::assertSame(405, $this->request('/admin', $token, ['input' => 'help'])->getStatusCode());
    }

    public function testTheOverviewObeysPermissions(): void
    {
        $this->send('article create snow title="First snow"');
        $this->send('menu create main');
        $token = $this->token('bela');
        $page = $this->overview($token);
        self::assertStringContainsString('Your roles do not let you see', $page);
        foreach (['First snow', 'Articles', 'Pages', 'Menus', 'Proposals', 'front page'] as $text) {
            self::assertStringNotContainsString($text, $page);
        }

        $this->send('role create reader');
        $this->send('role reader grant content.read');
        $this->send('user bela add-role reader');
        $page = $this->overview($token);
        self::assertStringContainsString('First snow', $page);
        self::assertStringNotContainsString('Your roles do not let you see', $page);
        self::assertStringNotContainsString('Menus', $page);
    }

    public function testSessionsEnd(): void
    {
        $token = $this->token('anna');
        $this->connection->executeStatement('UPDATE user_session SET last_seen_at = last_seen_at - INTERVAL 13 HOUR');
        self::assertSame(303, $this->request('/admin', $token)->getStatusCode());

        $token = $this->token('anna');
        self::assertSame(1, $this->number('SELECT COUNT(*) FROM user_session'));
        $this->connection->executeStatement('UPDATE user_session SET created_at = created_at - INTERVAL 8 DAY');
        self::assertSame(303, $this->request('/admin', $token)->getStatusCode());
    }

    public function testChangingTheOwnPassword(): void
    {
        $here = $this->token('anna');
        $elsewhere = $this->token('anna');
        $new = 'another long password';

        self::assertSame(422, $this->request('/admin/password', $here, ['current' => 'wrong', 'new' => $new, 'repeated' => $new])->getStatusCode());
        self::assertSame(422, $this->request('/admin/password', $here, ['current' => self::PASSWORD, 'new' => $new, 'repeated' => 'x'])->getStatusCode());
        self::assertSame(422, $this->request('/admin/password', $here, ['current' => self::PASSWORD, 'new' => 'short', 'repeated' => 'short'])->getStatusCode());
        self::assertSame(200, $this->request('/admin', $elsewhere)->getStatusCode());

        $response = $this->request('/admin/password', $here, ['current' => self::PASSWORD, 'new' => $new, 'repeated' => $new]);
        self::assertSame(303, $response->getStatusCode());
        self::assertSame(200, $this->request('/admin', (string) $response->headers->getCookies()[0]->getValue())->getStatusCode());
        self::assertSame(303, $this->request('/admin', $here)->getStatusCode());
        self::assertSame(303, $this->request('/admin', $elsewhere)->getStatusCode());
        self::assertSame(422, $this->signIn('anna')->getStatusCode());
        self::assertSame(303, $this->signIn('anna', $new)->getStatusCode());
    }

    public function testPasswordsAreCheckedAndNeverLogged(): void
    {
        $anna = $this->users()->get('anna');
        foreach (['too short', str_repeat('á', 37), "twelve\0or more", "\xFFtwelve or more"] as $bad) {
            try {
                $this->passwords()->set($anna, $bad);
                self::fail('The password should have been refused.');
            } catch (CommandError) {
            }
        }
        $this->send('user remove bela');
        $this->send('undo');

        self::assertFalse($this->users()->get('bela')->hasPassword);
        self::assertSame(0, $this->number("SELECT COUNT(*) FROM command_log WHERE changes LIKE '%$2y$%'"));
    }

    public function testThePasswordCommand(): void
    {
        $token = $this->token('bela');
        $tester = new CommandTester(new PasswordCommand($this->users(), $this->passwords(), new Sessions($this->connection, $this->users())));

        $tester->setInputs(['a brand new password', 'something else']);
        self::assertSame(1, $tester->execute(['user' => 'bela']));
        $tester->setInputs(['a brand new password', 'a brand new password']);
        self::assertSame(0, $tester->execute(['user' => 'bela']));
        self::assertStringNotContainsString('a brand new password', $tester->getDisplay());
        self::assertSame(303, $this->request('/admin', $token)->getStatusCode());
        self::assertSame(303, $this->signIn('bela', 'a brand new password')->getStatusCode());
        self::assertSame(1, $tester->execute(['user' => 'nobody']));
    }

    public function testTheOverviewShowsIncomingNews(): void
    {
        $token = $this->token('anna');
        self::assertStringContainsString('There are no sources yet', $this->overview($token));

        $this->send('source create lap type=feed address=https://a.example/rss title="A <Lap>"');
        self::assertStringContainsString('the scheduled task', $this->overview($token));
        $this->connection->executeStatement("INSERT INTO source_state (source, tried_at, succeeded_at, visited) SELECT name, UTC_TIMESTAMP(), UTC_TIMESTAMP(), 'x' FROM source");
        $this->connection->executeStatement("INSERT INTO news (source, item_hash, title, content, link, published_at, received_at, seen_at) VALUES ('lap', 'x', '<b>Hír', '', 'https://a.example/1', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())");
        $this->connection->executeStatement('INSERT INTO news_state (news_id) VALUES (1)');
        $page = $this->overview($token);
        self::assertStringContainsString('&lt;b&gt;Hír', $page);
        self::assertStringContainsString('A &lt;Lap&gt;', $page);
        self::assertStringContainsString('1 new', $page);
        self::assertStringContainsString('href="https://a.example/1"', $page);

        $this->send('role create reader');
        $this->send('role reader grant news.read');
        $this->send('user bela add-role reader');
        $page = $this->overview($this->token('bela'));
        self::assertStringContainsString('Incoming news', $page);
        self::assertStringNotContainsString('News sources', $page);
    }

    private function signIn(string $name, string $password = self::PASSWORD, string $address = '192.0.2.7'): Response
    {
        return $this->request('/admin/sign-in', '', ['name' => $name, 'password' => $password], ['REMOTE_ADDR' => $address]);
    }

    private function token(string $name): string
    {
        return (string) $this->signIn($name)->headers->getCookies()[0]->getValue();
    }

    /**
     * @phpstan-impure
     */
    private function overview(string $token): string
    {
        $response = $this->request('/admin', $token);
        self::assertSame(200, $response->getStatusCode());

        return (string) $response->getContent();
    }

    /**
     * @param array<string, string> $fields
     *
     * @phpstan-impure
     */
    private function console(string $token, string $input, array $fields = [], int $code = 200): string
    {
        $response = $this->request('/admin/console', $token, ['input' => $input, ...$fields], ['HTTP_X_CONSOLE' => '1']);
        self::assertSame($code, $response->getStatusCode());

        return (string) $response->getContent();
    }

    /**
     * @param array<string, mixed>|null $fields null for GET
     * @param array<string, string>     $server
     */
    private function request(string $address, string $token = '', ?array $fields = null, array $server = []): Response
    {
        return $this->kernel->frontController()->handle(Request::create(
            'https://localhost' . $address,
            $fields === null ? 'GET' : 'POST',
            $fields === null ? [] : ['form_token' => Sessions::formToken($token), ...$fields],
            $token === '' ? [] : [self::COOKIE => $token],
            server: $server,
        ));
    }

    /**
     * @phpstan-impure
     */
    private function number(string $sql, string ...$values): int
    {
        $number = $this->connection->fetchOne($sql, array_values($values));

        return \is_int($number) ? $number : -1;
    }

    private function users(): Users
    {
        return new Users($this->connection, new Roles($this->connection));
    }

    private function passwords(): Passwords
    {
        return new Passwords($this->connection);
    }
}
