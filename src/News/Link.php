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
