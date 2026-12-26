<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\FeedReader;
use Campanella\News\Incoming;
use Campanella\News\JsonReader;
use Campanella\News\MailReader;
use Campanella\News\UnreadableNews;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadersTest extends TestCase
{
    public function testRss(): void
    {
        $items = FeedReader::read(<<<'XML'

            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:media="http://search.yahoo.com/mrss/" xmlns:atom="http://www.w3.org/2005/Atom">
              <channel>
                <title>Channel</title><link>https://a.example</link><atom:link rel="self" href="https://a.example/rss"/>
                <item>
                  <media:title>Photo</media:title>
                  <title><![CDATA[Tűz &amp; víz]]></title>
                  <link>https://a.example/1</link>
                  <pubDate>Sat, 26 Dec 2026 08:36:44 +0100</pubDate>
                  <description>Short</description>
                  <content:encoded><![CDATA[<p>The full text</p>]]></content:encoded>
                </item>
                <item><guid isPermaLink="true">https://a.example/2</guid><description>&lt;b&gt;No&lt;/b&gt; title</description><content:encoded/></item>
              </channel>
            </rss>
            XML);

        self::assertSame(['Tűz & víz', 'No title'], array_column($items, 'title'));
        self::assertSame(['The full text', 'No title'], array_column($items, 'text'));
        self::assertSame(['https://a.example/1', 'https://a.example/2'], array_column($items, 'link'));
        self::assertSame(['', 'https://a.example/2'], array_column($items, 'id'));
        self::assertSame('2026-12-26 07:36:44', self::time($items[0]));
    }

    public function testRdfAndAtom(): void
    {
        $rdf = FeedReader::read('<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns="http://purl.org/rss/1.0/" xmlns:dc="http://purl.org/dc/elements/1.1/">'
            . '<channel><title>C</title></channel><item><title>A</title><link>/x</link><dc:date>2026-01-02T03:04:05+01:00</dc:date></item></rdf:RDF>', 'https://a.example/rdf');
        self::assertSame(['A', 'https://a.example/x', '2026-01-02 02:04:05'], [$rdf[0]->title, $rdf[0]->link, self::time($rdf[0])]);

        $atom = FeedReader::read('<feed xmlns="http://www.w3.org/2005/Atom"><title>C</title><entry><id>urn:1</id><title type="html">A &amp;lt; B</title>'
            . '<link rel="enclosure" href="https://a.example/a.mp3"/><link href="https://a.example/1"/><updated>2026-01-02T03:04:05Z</updated>'
            . '<content type="xhtml"><div xmlns="http://www.w3.org/1999/xhtml"><p>One</p><p>Two</p></div></content></entry></feed>');
        self::assertSame(['urn:1', 'A < B', "One\n\nTwo", 'https://a.example/1'], [$atom[0]->id, $atom[0]->title, $atom[0]->text, $atom[0]->link]);
    }

    public function testADateInLowerCase(): void
    {
        $items = FeedReader::read('<rss><channel><item><title>A</title><pubdate>2026-01-02 03:04:05</pubdate></item></channel></rss>');
        self::assertSame('2026-01-02 03:04:05', self::time($items[0]));
    }

    public function testCharsets(): void
    {
        $feed = static fn(string $declaration): string => (string) iconv('UTF-8', 'ISO-8859-2', $declaration . '<rss><channel><item><title>Őrült tűz</title></item></channel></rss>');

        self::assertSame('Őrült tűz', FeedReader::read($feed('<?xml version="1.0" encoding="iso-8859-2"?>'), charset: 'utf-8')[0]->title);
        self::assertSame('Őrült tűz', FeedReader::read($feed(''), charset: 'iso-8859-2')[0]->title);
    }

    #[DataProvider('badFeeds')]
    public function testBadFeeds(string $xml, string $message): void
    {
        $this->expectException(UnreadableNews::class);
        $this->expectExceptionMessage($message);

        FeedReader::read($xml);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badFeeds(): iterable
    {
        yield 'empty' => ['', 'not a valid RSS'];
        yield 'web page' => ['<!DOCTYPE html><html><body><br>', 'a web page, not a feed'];
        yield 'other XML' => ['<urlset/>', 'neither RSS nor Atom'];
        yield 'entities' => ['<!DOCTYPE rss [<!ENTITY a "aaaa"><!ENTITY b "&a;&a;">]><rss><channel><item><title>&b;</title></item></channel></rss>', 'own entities'];
        yield 'files' => ['<!DOCTYPE rss [<!ENTITY a SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&a;</title></item></channel></rss>', 'own entities'];
    }

    public function testTimes(): void
    {
        $now = time();
        foreach (['', 'tomorrow', 'x 2026 y', '2999-01-01', '-5000-01-01'] as $time) {
            self::assertEqualsWithDelta($now, new Incoming('', 'A', time: $time)->publishedAt->getTimestamp(), 5, $time);
        }
        self::assertSame('2026-01-01 00:00:00', self::time(new Incoming('', 'A', time: '1767225600')));
        self::assertSame('2026-01-01 00:00:00', self::time(new Incoming('', 'A', time: '1767225600000')));
    }

    public function testJson(): void
    {
        $usual = JsonReader::read('{"status":"ok","articles":[{"title":"A","url":"/1","description":"<p>x</p>","publishedAt":"2026-01-02T03:04:05Z","id":7},{"title":null},"x"]}', [], 'https://a.example/api');
        self::assertCount(1, $usual);
        self::assertSame(['7', 'A', 'x', 'https://a.example/1'], [$usual[0]->id, $usual[0]->title, $usual[0]->text, $usual[0]->link]);

        $named = JsonReader::read('{"r":{"list":[{"h":{"hu":"B"},"title":"wrong"}]}}', ['items' => 'r.list', 'title' => 'h.hu']);
        self::assertSame('B', $named[0]->title);
        self::assertSame('C', JsonReader::read('{"headline":"C"}', [])[0]->title);
        self::assertSame('D', JsonReader::read('[{"title":"D"}]', [])[0]->title);
        self::assertSame([], JsonReader::read('{"items":[]}', []));
        self::assertSame('https://a.example/n/x%20y', JsonReader::read('[{"title":"E","slug":"x y"}]', ['link' => '/n/{slug}'], 'https://a.example/api')[0]->link);

        foreach (['', 'x', '1', '{"a":1}', '[{"a":1}]'] as $json) {
            try {
                JsonReader::read($json, []);
                self::fail($json . ' should have been refused.');
            } catch (UnreadableNews) {
            }
        }
    }

    public function testMail(): void
    {
        $letter = "From: =?UTF-8?Q?H=C3=ADrek?= <News@A.example>\r\nSubject: =?ISO-8859-2?Q?=D5r=FClt_t=FBz_=3Cb=3E?=\r\nMessage-ID: <1@a.example>\r\nDate: Fri, 2 Jan 2026 03:04:05 +0100\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=x\r\n\r\n--x\r\nContent-Type: text/plain\r\n\r\nplain\r\n"
            . "--x\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . base64_encode('<p>Első</p><p style="display:none">rejtett</p>') . "\r\n--x--\r\n";

        foreach (['news@a.example', '@a.example'] as $sender) {
            $item = MailReader::read($letter, $sender);
            self::assertSame(['1@a.example', 'Őrült tűz <b>', 'Első', '2026-01-02 02:04:05'], [$item->id, $item->title, $item->text, self::time($item)]);
        }
        self::assertSame("a < b\nc", MailReader::read("From: news@a.example\r\n\r\na < b\r\nc", '@a.example')->text);

        $this->expectExceptionMessage('A letter from "news@a.example" was refused');
        MailReader::read($letter, '@example');
    }

    private static function time(Incoming $item): string
    {
        return $item->publishedAt->format('Y-m-d H:i:s');
    }
}
