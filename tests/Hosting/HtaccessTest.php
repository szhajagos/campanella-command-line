<?php

declare(strict_types=1);

namespace Campanella\Tests\Hosting;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Sends real requests to the hosting simulation, where the project root is the web root.
 */
final class HtaccessTest extends TestCase
{
    public function testTheFrontControllerAnswers(): void
    {
        [$status, $body] = $this->get('/_status');

        self::assertSame(200, $status);
        self::assertStringContainsString('Campanella command-line is running.', $body);
    }

    public function testTheAuthorizationHeaderReachesPhp(): void
    {
        [, $body] = $this->get('/_status', ['Authorization: Bearer example']);

        self::assertStringContainsString('Authorization header: received', $body);
    }

    public function testStylesheetsAreServed(): void
    {
        self::assertSame(200, $this->get('/css/site.css')[0]);
        self::assertSame(200, $this->get('/lib/bootstrap/bootstrap.min.css')[0]);
        self::assertSame(200, $this->get('/js/console.js')[0]);
    }

    public function testTheAdminAreaAsksForSigningIn(): void
    {
        self::assertSame(303, $this->get('/admin')[0]);
        [$status, $body] = $this->get('/admin/sign-in');
        self::assertSame(200, $status);
        self::assertStringContainsString('type="password"', $body);
    }

    public function testAppsFindTheSignIn(): void
    {
        self::assertSame(405, $this->get('/mcp')[0]);
        self::assertSame(400, $this->get('/mcp', ['Content-Type: application/json'], '{')[0]);
        self::assertSame(401, $this->get('/mcp', ['Content-Type: application/json'], '{"jsonrpc":"2.0","id":1,"method":"tools/call"}')[0]);
        foreach (['/.well-known/oauth-protected-resource', '/.well-known/oauth-protected-resource/mcp', '/.well-known/oauth-authorization-server'] as $path) {
            [$status, $body] = $this->get($path);
            self::assertSame(200, $status);
            self::assertJson($body);
        }
    }

    #[DataProvider('frontControllerPaths')]
    public function testUnknownAddressesReachTheFrontController(string $path): void
    {
        self::assertSame([404, 'Page not found.'], $this->get($path));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function frontControllerPaths(): iterable
    {
        foreach (['/_missing/example', '/.well-known/missing', '/oauth/missing'] as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('protectedPaths')]
    public function testInternalFilesAreNotServed(string $path): void
    {
        [$status, $body] = $this->get($path);

        self::assertContains($status, [403, 404]);
        self::assertStringNotContainsString('Page not found.', $body, 'Apache itself must refuse the request.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function protectedPaths(): iterable
    {
        $paths = [
            '/.env', '/.env.example', '/.git/config', '/.htaccess', '/composer.json', '/composer.lock', '/compose.yaml',
            '/README.md', '/LICENSE', '/phpunit.dist.xml', '/phpstan.dist.neon', '/bin/campanella',
            '/src/', '/templates/page.html.twig', '/templates/admin/console.html.twig', '/src/Core/Kernel.php', '/vendor/autoload.php', '/vendor/composer/installed.json',
            '/database/migrations/', '/docker/db/test-database.sql', '/docs/README.md', '/tests/Hosting/HtaccessTest.php',
            '/public/', '/public/index.php', '/%73rc/Core/Kernel.php', '//src/Core/Kernel.php',
        ];
        foreach ($paths as $path) {
            yield $path => [$path];
        }
    }

    /**
     * @param list<string> $headers
     * @param string|null  $body    null for GET
     *
     * @return array{int, string}
     */
    private function get(string $path, array $headers = [], ?string $body = null): array
    {
        $base = getenv('HOSTING_URL') ?: 'http://localhost';
        $context = stream_context_create(['http' => [
            'method' => $body === null ? 'GET' : 'POST',
            'content' => (string) $body,
            'header' => $headers,
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
        ]]);
        $body = file_get_contents($base . $path, false, $context);
        self::assertIsString($body, 'The web server does not answer.');
        $statusLine = (http_get_last_response_headers() ?? [])[0] ?? '';
        $status = (int) (explode(' ', $statusLine)[1] ?? 0);
        self::assertGreaterThan(0, $status);

        return [$status, $body];
    }
}
