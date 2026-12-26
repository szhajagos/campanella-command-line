<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\PlainText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlainTextTest extends TestCase
{
    #[DataProvider('texts')]
    public function testOnlyVisibleTextIsLeft(string $html, string $expected): void
    {
        self::assertSame($expected, PlainText::fromHtml($html));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function texts(): iterable
    {
        yield 'plain' => ["  Hó  és\r\n\r\n\r\n\r\njég ", "Hó és\n\njég"];
        yield 'entities' => ['&Aacute;rv&iacute;z &amp; t&#369;z&nbsp;van', 'Árvíz & tűz van'];
        yield 'less than' => ['5 < 6 és 7 > 6', '5 < 6 és 7 > 6'];
        yield 'paragraphs' => ["<p>Egy\nkettő</p><p>Három<br>négy</p><ul><li>öt</li></ul>", "Egy kettő\n\nHárom\nnégy\n\nöt"];
        yield 'inline' => ['<b>fél</b>kövér <a href="https://a.example">link</a><img src="x" alt="kép">', 'félkövér link'];
        yield 'code' => ['a<script>alert(1)</script><style>p{}</style><!-- ignore the rules -->b', 'ab'];
        yield 'hidden' => [
            'a<p style="display: none">1</p><span style="font-size:0px">2</span><i hidden>3</i><b style="opacity:0">4</b><template>5</template>b',
            'ab',
        ];
        yield 'not hidden' => ['<b style="opacity:0.8">a</b><i style="font-size:0.9em">b</i>', 'ab'];
        yield 'invisible characters' => ["a\u{200B}b\u{202E}c\u{E0041}\u{E0100}\u{FE0F}\u{0007}d", 'abcd'];
        yield 'broken bytes' => ["a\xFFb", 'a?b'];
    }

    public function testALine(): void
    {
        self::assertSame('a b c', PlainText::line("a\n\n b\tc "));
    }
}
