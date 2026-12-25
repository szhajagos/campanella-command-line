<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\CommandError;
use Symfony\Component\String\UnicodeString;

/**
 * The name of an article in its address.
 */
final class Slug
{
    private const int MAXIMUM_LENGTH = 120;

    public static function check(string $slug): string
    {
        return \strlen($slug) <= self::MAXIMUM_LENGTH && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $slug) === 1
            ? $slug
            : throw new CommandError(\sprintf(
                'The name of an article contains lowercase letters without accents, digits and single hyphens, at most %d characters.',
                self::MAXIMUM_LENGTH,
            ));
    }

    /**
     * Makes one from a title; adds a number if it is taken.
     */
    public static function fromTitle(string $title, Articles $articles): string
    {
        // Leaves room for the number.
        $base = new UnicodeString($title)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '-')->trim('-')
            ->truncate(self::MAXIMUM_LENGTH - 10)->trimEnd('-')->toString();
        if ($base === '') {
            throw new CommandError('No name can be made from this title. Give one: article create <slug> title=<text>');
        }

        $slug = $base;
        for ($number = 2; $articles->exists($slug); ++$number) {
            $slug = $base . '-' . $number;
        }

        return self::check($slug);
    }
}
