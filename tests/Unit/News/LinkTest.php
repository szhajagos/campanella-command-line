<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\Link;
use PHPUnit\Framework\TestCase;

final class LinkTest extends TestCase
{
    public function testOnlyWebAddressesAreLinks(): void
    {
        self::assertSame('https://a.example/b?c=1#d', Link::resolve(' https://a.example/b?c=1#d '));
        self::assertSame('https://a.example/%C3%A1rv%C3%ADz%20%22x%22', Link::resolve('https://a.example/árvíz "x"'));
        self::assertSame('https://a.example/b', Link::resolve('/b', 'https://a.example/rss/all'));
        self::assertSame('http://c.example/b', Link::resolve('//c.example/b', 'http://a.example/rss'));
        foreach (['', '/b', 'javascript:alert(1)', 'data:text/html,x', 'ftp://a.example/', 'https://', 'https://me@a.example/', "java\nscript:x", 'https://a.example/' . str_repeat('a', 2000)] as $link) {
            self::assertNull(Link::resolve($link), $link);
        }
    }

    public function testTheSamePageHasOneIdentity(): void
    {
        $identity = Link::identity('https://www.a.example/news/1?id=5&page=2');
        self::assertNotNull($identity);
        foreach (['http://a.example/news/1/?page=2&id=5', 'https://m.A.example/news/1?id=5&utm_source=rss&page=2&fbclid=x#top'] as $same) {
            self::assertSame($identity, Link::identity($same), $same);
        }
        foreach (['https://a.example/news/1?id=6&page=2', 'https://a.example/news/2?id=5&page=2', 'https://b.example/news/1?id=5&page=2'] as $other) {
            self::assertNotSame($identity, Link::identity($other), $other);
        }
        self::assertNull(Link::identity('https://a.example/?utm_source=rss'));
    }

    public function testLinksOnAPage(): void
    {
        foreach ([
            '/x' => 'https://a.example/x',
            'x.html' => 'https://a.example/b/x.html',
            '../../x/./y?z=..' => 'https://a.example/x/y?z=..',
            '?id=1' => 'https://a.example/b/c?id=1',
            '//b.example/x' => 'https://b.example/x',
            'https://b.example/x' => 'https://b.example/x',
            '#top' => null,
            '' => null,
            'mailto:a@a.example' => null,
            'javascript:void(0)' => null,
        ] as $link => $expected) {
            self::assertSame($expected, Link::absolute($link, 'https://a.example/b/c?d=/e/'), $link);
        }
    }
}
