<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\Incoming;
use Campanella\News\PageDate;
use Campanella\News\PageReader;
use Campanella\News\UnreadableNews;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageReaderTest extends TestCase
{
    private const string ADDRESS = 'https://a.example/office/news';

    public function testLinksWithATitleAndADate(): void
    {
        $items = self::read(<<<'HTML'
            <nav><a href="/news/old">An old item of the menu 2020.01.01.</a></nav>
            <main><h1>News of the office</h1>
              <div class="card"><div><span>Press</span> <span>2026.01.22.</span></div>
                <h3><a href="/news/one">Már készülnek az új adatlapok</a></h3>
                <div><p>Az első mondat a 2026. március 31-i határidőről szól.</p></div><a href="/news/one">Tovább</a><a href="/tag/x">Címke</a></div>
              <a href="two.html"><span>Results2026. 01. 21.</span><h2>The second item </h2><p>Its lead is a sentence.</p><span>More</span></a>
              <a href="/news/hidden" style="display:none"><h2>Something that nobody sees</h2> 2026-01-20</a>
              <p><a href="/about">About the history of this office</a></p>
              <article><a href="/news/three"><img src="x.jpg" alt=""></a><h2>Third</h2><time datetime="2026-01-19T10:00:00+01:00">yesterday</time><a href="/news/three">Read the whole third item</a></article>
              <a href="https://b.example/">Another site with a long name 2026-01-01</a>
            </main>
            <footer><a href="/privacy">Privacy statement of the office 2026-01-01</a></footer>
            HTML);

        self::assertSame(['Már készülnek az új adatlapok', 'The second item', 'Read the whole third item'], array_column($items, 'title'));
        self::assertSame(['https://a.example/news/one', 'https://a.example/office/two.html', 'https://a.example/news/three'], array_column($items, 'link'));
        self::assertSame(['Az első mondat a 2026. március 31-i határidőről szól.', 'Its lead is a sentence.', ''], array_column($items, 'text'));
        // Midnight in Budapest.
        self::assertSame(['2026-01-21 23:00:00', '2026-01-20 23:00:00', '2026-01-19 09:00:00'], array_map(self::time(...), $items));
    }

    public function testChosenLinksNeedNoDate(): void
    {
        $html = '<base href="/x/"><a href="news/1">One</a><a href="news/2?p=1#top">Two</a><a href="/other/3">Another long title 2026-01-01</a>';

        $items = self::read($html, ['link' => '/x/news/*']);
        self::assertSame(['One', 'Two'], array_column($items, 'title'));
        self::assertEqualsWithDelta(time(), $items[0]->publishedAt->getTimestamp(), 5);
        self::assertCount(1, self::read($html, ['link' => 'https://a.example/other/*']));
    }

    public function testAListInJson(): void
    {
        $list = [
            ['name' => 'Első <hír>', 'slug' => 'elso', 'date' => '2026-01-02', 'description' => 'Bevezető.', 'column' => ['slug' => 'a']],
            ['name' => 'Dátum nélkül', 'slug' => 'masodik', 'date' => null, 'column' => null],
        ];
        $state = ['menu' => [['name' => 'Menu', 'slug' => 'menu']], '1' => ['b' => ['data' => $list]], 'again' => ['data' => $list]];
        $html = '<p>12345</p><script>var x = {};</script><script id="state" type="application/json">' . json_encode($state, \JSON_HEX_TAG) . '</script>';

        $items = self::read($html, ['link' => '/news/{slug}']);
        self::assertSame(['https://a.example/news/elso', 'https://a.example/news/masodik'], array_column($items, 'link'));
        self::assertSame(['Első', 'Bevezető.', '2026-01-02 00:00:00'], [$items[0]->title, $items[0]->text, self::time($items[0])]);
        self::assertCount(1, self::read($html, ['link' => '/{column.slug}/{slug}']));
        self::assertSame('Bevezető.', self::read($html, ['link' => '/{slug}', 'title' => 'description'])[0]->title);
    }

    public function testCharset(): void
    {
        $html = (string) iconv('UTF-8', 'ISO-8859-2', '<a href="/1">Őrült tűz a külvárosban 2026-01-02</a>');

        self::assertSame('Őrült tűz a külvárosban', PageReader::read($html, [], self::ADDRESS, 'iso-8859-2')[0]->title);
        self::assertCount(1, PageReader::read($html, [], self::ADDRESS, 'no-such-charset'));
    }

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('pagesWithoutNews')]
    public function testPagesWithoutNews(string $html, array $fields, string $message): void
    {
        $this->expectException(UnreadableNews::class);
        $this->expectExceptionMessage($message);

        self::read($html, $fields);
    }

    /**
     * @return iterable<string, array{string, array<string, string>, string}>
     */
    public static function pagesWithoutNews(): iterable
    {
        yield 'empty' => ['', [], 'Say which links are news'];
        yield 'nothing fits' => ['<a href="/a">x</a>', ['link' => '/b/*'], 'No link on the page fits'];
        yield 'no JSON' => ['<script type="application/json">{x</script>', ['link' => '/b/{slug}'], 'carries no JSON'];
        yield 'feed' => ['<?xml version="1.0"?> <rss><channel/></rss>', [], 'type=feed'];
    }

    #[DataProvider('dates')]
    public function testDates(string $text, ?string $expected, string $rest = ''): void
    {
        self::assertSame($expected, PageDate::read($text, new \DateTimeZone('Europe/Budapest'))?->format('Y-m-d H:i P'));
        self::assertSame($rest, PageDate::strip($text));
    }

    /**
     * @return iterable<array{0: string, 1: string|null, 2?: string}>
     */
    public static function dates(): iterable
    {
        yield ['2026. 01. 02.', '2026-01-02 00:00 +01:00'];
        yield ['2026.07.02. 9:05', '2026-07-02 09:05 +02:00'];
        yield ['2026-01-02T03:04:05Z', '2026-01-02 03:04 +00:00'];
        yield ['2026. január 2., 10:15', '2026-01-02 10:15 +01:00'];
        yield ['2026. szept. 2.', '2026-09-02 00:00 +02:00'];
        yield ['02.01.2026', '2026-01-02 00:00 +01:00'];
        yield ['2 January 2026', '2026-01-02 00:00 +01:00'];
        yield ['January 2nd, 2026 | Fire in the town', '2026-01-02 00:00 +01:00', 'Fire in the town'];
        yield ['Hír2026. 01. 02.', '2026-01-02 00:00 +01:00', 'Hír'];
        yield ['2026. 13. 02.', null, ''];
        yield ['2026. január 2-án lép életbe', null, '2026. január 2-án lép életbe'];
        yield ['It ends on 2026-01-02 at noon', null, 'It ends on 2026-01-02 at noon'];
        yield ['2027-es költségvetés', null, '2027-es költségvetés'];
    }

    /**
     * @param array<string, string> $fields
     *
     * @return list<Incoming>
     */
    private static function read(string $html, array $fields = []): array
    {
        return PageReader::read($html, $fields, self::ADDRESS, 'utf-8', new \DateTimeZone('Europe/Budapest'));
    }

    private static function time(Incoming $item): string
    {
        return $item->publishedAt->format('Y-m-d H:i:s');
    }
}
