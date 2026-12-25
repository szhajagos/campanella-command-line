<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\Routing;

use Campanella\Command\CommandError;
use Campanella\Routing\PathPattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathPatternTest extends TestCase
{
    public function testMatching(): void
    {
        $pattern = new PathPattern('/news/{year}/{slug}');

        self::assertSame(['year' => '2026', 'slug' => 'árvíz'], $pattern->match('/news/2026/árvíz'));
        self::assertNull($pattern->match('/news/2026'));
        self::assertNull($pattern->match('/news/2026/'));
        self::assertNull($pattern->match('/other/2026/a'));
        self::assertSame([], new PathPattern('/')->match('/'));
        self::assertNull(new PathPattern('/')->match('/a'));
    }

    public function testFixedSegmentsComeFirst(): void
    {
        $patterns = array_map(
            static fn(string $path): PathPattern => new PathPattern($path),
            ['/{page}', '/news/{slug}', '/news/today', '/', '/{a}/today'],
        );
        usort($patterns, PathPattern::compare(...));

        self::assertSame(
            ['/', '/news/today', '/news/{slug}', '/{page}', '/{a}/today'],
            array_column($patterns, 'path'),
        );
    }

    #[DataProvider('invalidPaths')]
    public function testInvalidAddressesAreRejected(string $path): void
    {
        $this->expectException(CommandError::class);
        new PathPattern($path);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPaths(): iterable
    {
        $paths = [
            '', 'news', '/news/', '//news', '/News', '/a b', '/a.md', '/_status', '/.env', '/../a', "/a\n",
            '/a{b}', '/{B}', '/{a}/{a}', '/mcp', '/admin/users', '/vendor', '/' . str_repeat('a', 255),
        ];
        foreach ($paths as $path) {
            yield json_encode($path, \JSON_THROW_ON_ERROR) => [$path];
        }
    }
}
