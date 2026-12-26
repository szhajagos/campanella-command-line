<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * A published article with its full text.
 */
final readonly class PublishedArticle
{
    /**
     * @param list<Tag>    $tags
     * @param list<Origin> $origins
     */
    public function __construct(
        public NewsItem $item,
        public string $body,
        public TextFormat $format,
        public array $tags,
        public array $origins,
    ) {}
}
