<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Core\Kernel;
use Symfony\Component\HttpFoundation\Request;

final class PageTest extends SiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->send('layout create home');
        $this->send('layout home add-region main');
    }

    public function testAPageShowsItsLayout(): void
    {
        $this->send('config set site.name "Esti <Harang>"');
        $this->send('config set site.language hu');
        $this->send('layout home region main add-column width=8');
        $this->send('block create region=main column=1 type=text content="Első <b>\n\nMásodik"');
        $this->send('route create / layout=home title=Címlap');

        $html = $this->html('/');
        self::assertStringContainsString('<html lang="hu">', $html);
        self::assertStringContainsString('<title>Címlap – Esti &lt;Harang&gt;</title>', $html);
        self::assertStringContainsString('<main class="region region-main container py-3">', $html);
        self::assertStringContainsString('class="col-md-8"', $html);
        self::assertStringContainsString('<p>Első &lt;b&gt;</p>', $html);
        self::assertStringContainsString('<p>Második</p>', $html);
    }

    public function testDangerousHtmlIsRemoved(): void
    {
        $this->send('block create region=main type=html content=\'<h2>Hír</h2><a href="/news/a">a</a><a href="javascript:alert(1)">b</a>'
            . '<img src="https://example.com/a.png" onerror="alert(1)"><script>alert(1)</script><iframe src="https://example.com"></iframe>\'');
        $this->send('route create / layout=home');

        $html = $this->html('/');
        self::assertStringContainsString('<h2>Hír</h2><a href="/news/a">a</a>', $html);
        self::assertStringContainsString('src="https://example.com/a.png"', $html);
        foreach (['alert', 'onerror', '<script', '<iframe', 'javascript:'] as $dangerous) {
            self::assertStringNotContainsString($dangerous, $html);
        }
        self::assertStringContainsString("script-src 'none'", (string) $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function testLongHtmlIsNotCutOff(): void
    {
        $this->send('block create region=main type=html content="<p>' . str_repeat('árvíz ', 30_000) . 'VÉGE</p>"');
        $this->send('route create / layout=home');

        self::assertStringContainsString('VÉGE</p>', $this->html('/'));
    }

    public function testAddresses(): void
    {
        $this->send('route create /news/{slug} layout=home title=Any');
        $this->send('route create /news/today layout=home title=Today');

        self::assertStringContainsString('<title>Today', $this->html('/news/today'));
        self::assertStringContainsString('<title>Any', $this->html('/news/yesterday'));
        self::assertSame(404, $this->get('/news')->getStatusCode());
        self::assertSame(404, $this->get('/news/a/b')->getStatusCode());

        $redirect = $this->get('/news/today/');
        self::assertSame([301, '/news/today'], [$redirect->getStatusCode(), $redirect->headers->get('Location')]);
        self::assertSame(404, $this->get('http://localhost//example.com/')->getStatusCode());

        $post = $this->kernel->frontController()->handle(Request::create('/news/today', 'POST'));
        self::assertSame(405, $post->getStatusCode());
    }

    public function testRouteCommands(): void
    {
        $this->send('route create /news/{slug} layout=home');

        $this->assertFails('route create /news/{slug} layout=home', 'already exists');
        $this->assertFails('route create /news/{id} layout=home', 'already exists');
        $this->assertFails('route create /a layout=missing', 'There is no layout named "missing"');
        $this->assertFails('route create /a layout=home template=missing', 'Available: page.');
        $this->assertFails('route set /a title=x', 'There is no route for /a');
        $this->assertFails('route set /news/{slug}', 'at least one');
        $this->assertFails('route remove /a', 'There is no route for /a');

        $this->send('route set /news/{slug} title=News');
        self::assertSame(
            [['path' => '/news/{slug}', 'layout' => 'home', 'template' => 'page', 'title' => 'News', 'shows' => '']],
            $this->send('route list')->outcome->rows,
        );
        $this->send('route remove /news/{slug}');
        self::assertSame(404, $this->get('/news/a')->getStatusCode());
        $this->send('undo');
        self::assertSame(200, $this->get('/news/a')->getStatusCode());
    }

    public function testTheStatusPageHidesDetailsOutsideDebugMode(): void
    {
        $debug = new Kernel(\dirname(__DIR__, 2), self::configuration(debug: true));

        // Without a route for the start page the status page takes its place.
        self::assertSame($this->html('/_status'), $this->html('/'));
        self::assertStringNotContainsString(\PHP_VERSION, $this->html('/_status'));
        self::assertStringContainsString(
            \PHP_VERSION,
            (string) $debug->frontController()->handle(Request::create('/_status'))->getContent(),
        );
    }

    public function testAnUnreachableDatabaseGivesAnHonestAnswer(): void
    {
        $previous = ini_set('error_log', '/dev/null');
        try {
            $broken = new Kernel(\dirname(__DIR__, 2), self::configuration('127.0.0.1'));
            $response = $broken->frontController()->handle(Request::create('/'));
        } finally {
            ini_set('error_log', (string) $previous);
        }

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('The site is temporarily unavailable.', $response->getContent());
    }
}
