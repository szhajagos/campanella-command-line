<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Web addresses from outside.
 */
final class Link
{
    private const int MAXIMUM_LENGTH = 1500;

    /** Parameters that say where a reader came from, not what they read. */
    private const string TRACKING = '/^(utm_|fbclid$|gclid$|mc_[ce]id$|_ga$|igshid$|cmpid$|ref$|ref_src$|xtor$)/i';

    /**
     * @return string|null null if it is not an http or https address
     */
    public static function resolve(string $link, string $base = ''): ?string
    {
        $link = trim($link);
        $home = parse_url($base);
        if (\is_array($home) && isset($home['scheme'], $home['host']) && str_starts_with($link, '/')) {
            $link = str_starts_with($link, '//')
                ? $home['scheme'] . ':' . $link
                : $home['scheme'] . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '') . $link;
        }
        // Accents and spaces are common in addresses, although they should be encoded.
        $link = (string) preg_replace_callback('/[^\x21-\x7E]|["<>\\\\^`{|}]/', static fn(array $match): string => rawurlencode($match[0]), $link);
        if (\strlen($link) > self::MAXIMUM_LENGTH || preg_match('~^https?://[^/?#@\s]+(?:[/?#]|$)~i', $link) !== 1) {
            return null;
        }

        return \is_string(parse_url($link, \PHP_URL_HOST)) ? $link : null;
    }

    /**
     * The full address of a link on a web page, which can also be relative to the page.
     *
     * @return string|null null if it leads nowhere else or is not an http or https address
     */
    public static function absolute(string $link, string $page): ?string
    {
        $link = trim($link);
        if ($link === '' || $link[0] === '#') {
            return null;
        }
        if ($link[0] !== '/' && preg_match('/^[a-z][a-z0-9+.-]*:/i', $link) !== 1) {
            $path = parse_url($page, \PHP_URL_PATH) ?: '/';
            $link = $link[0] === '?' ? $path . $link : substr($path, 0, (int) strrpos($path, '/') + 1) . $link;
        }
        if ($link[0] === '/' && !str_starts_with($link, '//')) {
            preg_match('/^([^?#]*)(.*)$/s', $link, $parts);
            $steps = [];
            foreach (explode('/', $parts[1] ?? '') as $step) {
                if ($step === '..') {
                    \count($steps) > 1 && array_pop($steps);
                } elseif ($step !== '.') {
                    $steps[] = $step;
                }
            }
            $end = preg_match('~/\.{1,2}$~', $parts[1] ?? '') === 1 ? '/' : '';
            $link = implode('/', $steps) . $end . ($parts[2] ?? '');
        }

        return self::resolve($link, $page);
    }

    /**
     * What two addresses of the same page have in common.
     *
     * @return string|null null for a front page, which many news items can point to
     */
    public static function identity(string $link): ?string
    {
        $parts = parse_url($link);
        if (!\is_array($parts) || !isset($parts['host'])) {
            return null;
        }
        $path = rtrim($parts['path'] ?? '', '/');
        $query = array_filter(
            explode('&', $parts['query'] ?? ''),
            static fn(string $parameter): bool => $parameter !== '' && preg_match(self::TRACKING, explode('=', $parameter)[0]) !== 1,
        );
        sort($query);
        if ($path === '' && $query === []) {
            return null;
        }

        return hash('sha256', preg_replace('/^(www|m|amp)\./', '', strtolower($parts['host'])) . $path . '?' . implode('&', $query));
    }

    public static function host(string $link): string
    {
        return strtolower((string) parse_url($link, \PHP_URL_HOST));
    }
}
