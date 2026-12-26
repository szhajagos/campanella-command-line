<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Turns text from outside into plain text that holds nothing a reader would not see.
 *
 * Hidden parts are a usual way to smuggle instructions to an AI assistant.
 */
final class PlainText
{
    /** Enough for every news item; keeps the parser from working on endless input. */
    private const int MAXIMUM_BYTES = 500_000;

    private const array SKIPPED = ['script', 'style', 'template', 'head', 'title', 'iframe', 'object', 'svg', 'math', 'noscript', 'select', 'textarea'];
    private const array BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'div', 'dl', 'dd', 'dt', 'figure', 'figcaption', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'pre', 'section', 'table', 'tr', 'ul',
    ];

    public static function fromHtml(string $html): string
    {
        $html = mb_scrub(substr($html, 0, self::MAXIMUM_BYTES));
        if (strpbrk($html, '<&') === false) {
            return self::clean($html);
        }
        $body = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . $html, \LIBXML_NOERROR, 'UTF-8')->body;

        return $body === null ? '' : self::clean(self::read($body));
    }

    /**
     * What a reader sees of a part of a web page; nothing if it stands in a hidden one.
     */
    public static function fromElement(\Dom\Element $element): string
    {
        for ($node = $element; $node instanceof \Dom\Element; $node = $node->parentNode) {
            if (self::isHidden($node)) {
                return '';
            }
        }

        return self::clean(self::read($element));
    }

    /**
     * The same on a single line.
     */
    public static function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::clean($text)));
    }

    private static function clean(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", mb_scrub($text));
        // Control characters, invisible ones, and selectors that can carry hidden text.
        $text = (string) preg_replace('/[^\P{C}\n\t]|[\x{FE00}-\x{FE0F}\x{E0000}-\x{E0FFF}\x{115F}\x{1160}\x{3164}\x{FFA0}]/u', '', $text);
        $text = (string) preg_replace(['/[^\S\n]+/u', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $text);

        return trim($text);
    }

    private static function read(\Dom\Node $node): string
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof \Dom\Text) {
                $text .= preg_replace('/\s+/u', ' ', $child->data);
            } elseif ($child instanceof \Dom\Element && !self::isHidden($child)) {
                $name = $child->localName;
                $text .= match (true) {
                    $name === 'br' => "\n",
                    \in_array($name, self::BLOCKS, true) => "\n\n" . self::read($child) . "\n\n",
                    $name === 'td', $name === 'th' => self::read($child) . ' ',
                    default => self::read($child),
                };
            }
        }

        return $text;
    }

    private static function isHidden(\Dom\Element $element): bool
    {
        return \in_array($element->localName, self::SKIPPED, true)
            || $element->hasAttribute('hidden')
            || preg_match(
                '/display\s*:\s*none|visibility\s*:\s*hidden|(?:font-size|opacity|max-height)\s*:\s*0(?![.\d]*[1-9])/i',
                $element->getAttribute('style') ?? '',
            ) === 1;
    }
}
