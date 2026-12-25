<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * What a list block or an address can show.
 */
enum ContentQuery: string
{
    /** The article named by the {slug} variable of the address. */
    case Article = 'article';

    /** The most recently published articles. */
    case LatestNews = 'latest-news';

    /** The articles with the tag named by the {tag} variable of the address. */
    case Tag = 'tag';

    /**
     * The variable that the address must have, or null if it needs none.
     */
    public function variable(): ?string
    {
        return match ($this) {
            self::Article => 'slug',
            self::Tag => 'tag',
            self::LatestNews => null,
        };
    }
}
