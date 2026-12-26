<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Finds news on an ordinary web page: links with a title and a date nearby, or a list in the JSON that the page carries.
 */
final class PageReader
{
    /** Shorter link texts are usually "More" or the name of a section. */
    private const int MINIMUM_TITLE = 15;
    private const int MAXIMUM_LINKS = 500;
    private const string MENUS = 'nav, footer, [role=navigation], [role=menu], [role=menubar], [role=menuitem]';
    private const string HEADINGS = 'h1, h2, h3, h4, h5, h6';

    /**
     * @param array<string, string> $fields   "link" is an address with "*" for the links that count, or one with
     *                                        {parts} for a list in JSON; empty for all links with a date
     * @param string                $charset  from the HTTP header
     * @param \DateTimeZone         $timezone of the times on the page
     *
     * @return list<Incoming> in the order of the page
     *
     * @throws UnreadableNews
     */
    public static function read(string $html, array $fields, string $address, string $charset = '', ?\DateTimeZone $timezone = null): array
    {
        if (preg_match('/^\W*<(?:\?xml[^>]*>\s*<)?(?:rss|feed|rdf:RDF)\b/i', substr($html, 0, 1000)) === 1) {
            throw new UnreadableNews('The answer is a feed, not a web page. Create the source with type=feed.');
        }
        $document = self::parse($html, $charset);
        $pattern = $fields['link'] ?? '';
        if (str_contains($pattern, '{')) {
            $items = [];
            foreach ($document->querySelectorAll('script[type="application/json"]') as $script) {
                foreach (JsonReader::embedded($script->textContent ?? '', $fields, $address) as $item) {
                    $items[$item->link] ??= $item;
                }
            }
            if ($items === []) {
                throw new UnreadableNews('The page carries no JSON with a list of news that has the parts named in "link".');
            }

            return array_values($items);
        }

        $base = Link::absolute($document->querySelector('base[href]')?->getAttribute('href') ?? '', $address) ?? $address;
        $items = self::items(self::links($document, $base, $pattern, $address), $pattern !== '', $timezone ?? new \DateTimeZone('UTC'));
        if ($items === []) {
            throw new UnreadableNews($pattern === ''
                ? 'No links with a title and a date were found on the page. Say which links are news, such as fields="link=/news/*".'
                : 'No link on the page fits the "link" of the source.');
        }

        return $items;
    }

    private static function parse(string $html, string $charset): \Dom\HTMLDocument
    {
        try {
            return \Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR, $charset === '' ? null : $charset);
        } catch (\ValueError) {
            // The server names a charset that does not exist; the page itself may know better.
            return \Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR);
        }
    }

    /**
     * @return list<array{\Dom\Element, string}> the links that may lead to news, with their addresses
     */
    private static function links(\Dom\HTMLDocument $document, string $base, string $pattern, string $page): array
    {
        $links = [];
        foreach ($document->querySelectorAll('a[href]') as $link) {
            $address = Link::absolute($link->getAttribute('href') ?? '', $base);
            if ($address === null || Link::identity($address) === null || Link::identity($address) === Link::identity($page)) {
                continue;
            }
            if ($pattern !== '' ? !self::fits($address, $pattern) : !self::isTitle($link, $address, $page)) {
                continue;
            }
            $links[] = [$link, $address];
            if (\count($links) === self::MAXIMUM_LINKS) {
                break;
            }
        }

        return $links;
    }

    private static function fits(string $address, string $pattern): bool
    {
        $address = explode('#', $address)[0];
        if (str_starts_with($pattern, '/')) {
            $address = (string) preg_replace('~^https?://[^/?]+~i', '', $address);
        }

        return preg_match('~^' . str_replace('\*', '.*', preg_quote($pattern, '~')) . '$~Di', $address) === 1;
    }

    private static function isTitle(\Dom\Element $link, string $address, string $page): bool
    {
        return Link::host($address) === Link::host($page)
            && $link->closest(self::MENUS) === null
            && mb_strlen(self::title($link)) >= self::MINIMUM_TITLE;
    }

    /**
     * @param list<array{\Dom\Element, string}> $links
     * @param bool                              $areChosen whether links count that have no date
     *
     * @return list<Incoming>
     */
    private static function items(array $links, bool $areChosen, \DateTimeZone $timezone): array
    {
        // An item reaches as far as there is no link to another one.
        /** @var \SplObjectStorage<\Dom\Node, string|null> $areas */
        $areas = new \SplObjectStorage();
        foreach ($links as [$link, $address]) {
            for ($node = $link; $node instanceof \Dom\Element; $node = $node->parentNode) {
                $areas[$node] = !isset($areas[$node]) || $areas[$node] === $address ? $address : null;
            }
        }

        $items = [];
        foreach ($links as [$link, $address]) {
            $area = $link;
            while ($area->parentNode instanceof \Dom\Element && $area->parentNode->localName !== 'body' && $areas[$area->parentNode] !== null) {
                $area = $area->parentNode;
            }
            $title = self::title($link);
            if (mb_strlen($title) < self::MINIMUM_TITLE) {
                // The link may be a picture or say "More"; then the title stands next to it.
                $heading = $area->querySelector(self::HEADINGS);
                $title = $heading === null ? $title : self::text($heading);
            }
            [$time, $text] = self::timeAndText($area, $title, $timezone);
            if ($title === '' || $time === null && !$areChosen) {
                continue;
            }
            $item = new Incoming('', htmlspecialchars($title), htmlspecialchars($text), $address, $time?->format('c') ?? '');
            // Of several links to the same news the one with the longest title says the most.
            if (!isset($items[$address]) || mb_strlen($items[$address]->title) < mb_strlen($item->title)) {
                $items[$address] = $item;
            }
        }

        return array_values($items);
    }

    private static function title(\Dom\Element $link): string
    {
        $heading = $link->querySelector(self::HEADINGS);

        return self::text($heading ?? $link);
    }

    private static function text(\Dom\Element $element): string
    {
        return PageDate::strip(PlainText::line(PlainText::fromElement($element)));
    }

    /**
     * @return array{\DateTimeImmutable|null, string}
     */
    private static function timeAndText(\Dom\Element $area, string $title, \DateTimeZone $timezone): array
    {
        $time = PageDate::read($area->querySelector('time[datetime]')?->getAttribute('datetime') ?? '', $timezone);
        $lines = [];
        foreach (explode("\n", PlainText::fromElement($area)) as $line) {
            $date = PageDate::read($line, $timezone);
            $time ??= $date;
            $rest = PageDate::strip($line);
            // Sections, tags and "More" are short and no sentences.
            if ($rest !== $title && (mb_strlen($rest) >= 40 || preg_match('/\s.*[.!?…]$/u', $rest) === 1)) {
                $lines[] = $rest;
            }
        }

        return [$time, implode("\n\n", array_unique($lines))];
    }
}
