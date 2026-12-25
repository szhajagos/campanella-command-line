<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\CommandError;
use Symfony\Component\String\UnicodeString;

/**
 * The form of a title or name in addresses and commands.
 */
final class Slug
{
    private const int MAXIMUM_LENGTH = 120;

    public static function check(string $slug): string
    {
        return \strlen($slug) <= self::MAXIMUM_LENGTH && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $slug) === 1
            ? $slug
            : throw new CommandError(\sprintf(
                'A name in an address contains lowercase letters without accents, digits and single hyphens, at most %d characters.',
                self::MAXIMUM_LENGTH,
            ));
    }

    /**
     * Makes one from a title; adds a number if it is taken.
     */
    public static function fromTitle(string $title, Articles $articles): string
    {
        $base = self::fromText($title);
        $slug = $base;
        for ($number = 2; $articles->exists($slug); ++$number) {
            $slug = $base . '-' . $number;
        }

        return self::check($slug);
    }

    public static function fromText(string $text): string
    {
        // Leaves room for a number.
        $slug = new UnicodeString($text)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '-')->trim('-')
            ->truncate(self::MAXIMUM_LENGTH - 10)->trimEnd('-')->toString();
        if ($slug === '') {
            throw new CommandError(\sprintf('No address can be made from "%s". Give a slug, too.', $text));
        }

        return $slug;
    }
}
