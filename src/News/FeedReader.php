<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Reads RSS (0.9x, 1.0, 2.0) and Atom.
 */
final class FeedReader
{
    /**
     * @param string $charset from the HTTP header; counts only if the feed itself does not say it
     *
     * @return list<Incoming> as they are in the feed, usually newest first
     *
     * @throws UnreadableNews
     */
    public static function read(string $xml, string $base = '', string $charset = ''): array
    {
        $xml = ltrim($xml);
        $isDeclared = preg_match('/^(?:\xEF\xBB\xBF)?<\?xml[^>]*\bencoding\s*=/', $xml) === 1;
        try {
            $document = \Dom\XMLDocument::createFromString(
                $xml,
                \LIBXML_NONET | \LIBXML_NOERROR | \LIBXML_NOWARNING,
                $isDeclared || $charset === '' ? null : $charset,
            );
        } catch (\DOMException|\ValueError) {
            throw new UnreadableNews(
                stripos(substr($xml, 0, 1000), '<html') === false
                    ? 'The answer is not a valid RSS or Atom feed.'
                    : 'The answer is a web page, not a feed. Look for the RSS address of the site.',
            );
        }
        // A feed has no use for its own entities, and they can blow up to any size.
        if (($document->doctype->internalSubset ?? '') !== '') {
            throw new UnreadableNews('The feed defines its own entities, which is refused for safety.');
        }

        $root = $document->documentElement;
        if ($root === null || !\in_array($root->localName, ['rss', 'RDF', 'feed'], true)) {
            throw new UnreadableNews('The answer is XML, but neither RSS nor Atom.');
        }
        $items = [];
        foreach ($document->getElementsByTagNameNS('*', $root->localName === 'feed' ? 'entry' : 'item') as $element) {
            $items[] = $root->localName === 'feed' ? self::entry($element, $base) : self::item($element, $base);
        }

        return $items;
    }

    private static function item(\Dom\Element $item, string $base): Incoming
    {
        $parts = self::parts($item);
        $id = $parts['guid'] ?? '';
        $link = $parts['link'] ?? '';
        if ($link === '' && Link::resolve($id) !== null) {
            $link = $id;
        }

        return new Incoming(
            $id,
            $parts['title'] ?? '',
            // The longer one is the full text.
            self::longer($parts['encoded'] ?? '', $parts['description'] ?? ''),
            $link,
            ($parts['pubDate'] ?? '') ?: ($parts['pubdate'] ?? '') ?: ($parts['date'] ?? ''),
            $base,
        );
    }

    private static function entry(\Dom\Element $entry, string $base): Incoming
    {
        $parts = self::parts($entry);

        return new Incoming(
            $parts['id'] ?? '',
            $parts['title'] ?? '',
            self::longer($parts['content'] ?? '', $parts['summary'] ?? ''),
            $parts['link'] ?? '',
            ($parts['published'] ?? '') ?: ($parts['updated'] ?? ''),
            $base,
        );
    }

    /**
     * @return array<string, string> the first of each kind, by name without the prefix; plain ones win over prefixed ones
     */
    private static function parts(\Dom\Element $item): array
    {
        $parts = $prefixed = [];
        foreach ($item->childNodes as $child) {
            if (!$child instanceof \Dom\Element) {
                continue;
            }
            $name = $child->localName;
            $value = trim($child->textContent ?? '');
            if ($name === 'link' && $child->hasAttribute('href')) {
                // Atom has several links; "alternate" is the page itself.
                if (!\in_array($child->getAttribute('rel') ?? 'alternate', ['', 'alternate'], true)) {
                    continue;
                }
                $value = trim($child->getAttribute('href') ?? '');
            } elseif ($child->getAttribute('type') === 'xhtml') {
                $value = $child->innerHTML;
            }
            if ($child->prefix === null || $child->prefix === '') {
                $parts[$name] ??= $value;
            } else {
                $prefixed[$name] ??= $value;
            }
        }

        return [...$prefixed, ...$parts];
    }

    private static function longer(string $a, string $b): string
    {
        return \strlen($a) >= \strlen($b) ? $a : $b;
    }
}
