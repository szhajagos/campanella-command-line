<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\Robots;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RobotsTest extends TestCase
{
    #[DataProvider('examples')]
    public function testRules(string $robots, string $path, bool $expected): void
    {
        self::assertSame($expected, Robots::permits(Robots::parse($robots), $path));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function examples(): iterable
    {
        yield 'empty' => ['', '/a', true];
        yield 'a web page instead' => ["<!DOCTYPE html>\n<title>Not found</title>", '/a', true];
        yield 'other part' => ["User-agent: *\nDisallow: /publicapi", '/news', true];
        yield 'the part' => ["User-agent: *\r\nDisallow: /publicapi", '/publicapi/pages', false];
        yield 'nothing forbidden' => ["User-agent: *\nDisallow:", '/a', true];
        yield 'everything' => ["user-agent: *\ndisallow: / # all", '/a', false];
        yield 'for others' => ["User-agent: Googlebot\nDisallow: /", '/a', true];
        yield 'by name' => ["User-agent: *\nDisallow:\n\nUser-agent: Other\nUser-agent: campanella/1.0\nDisallow: /", '/a', false];
        yield 'own rules replace the common ones' => ["User-agent: Campanella\nDisallow: /x\n\nUser-agent: *\nDisallow: /", '/a', true];
        yield 'longest wins' => ["User-agent: *\nDisallow: /\nAllow: /news", '/news/1', true];
        yield 'equal length' => ["User-agent: *\nDisallow: /a\nAllow: /a", '/a', true];
        yield 'star' => ["User-agent: *\nDisallow: /*.pdf$", '/x/a.pdf', false];
        yield 'end' => ["User-agent: *\nDisallow: /*.pdf$", '/x/a.pdf?b', true];
        yield 'query' => ["User-agent: *\nDisallow: /*?page=", '/news?page=2', false];
        yield 'encoding' => ["User-agent: *\nDisallow: /hír", '/h%c3%adr', false];
    }
}
