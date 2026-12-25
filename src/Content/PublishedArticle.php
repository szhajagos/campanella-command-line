<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * A published article with its full text.
 */
final readonly class PublishedArticle
{
    public function __construct(
        public NewsItem $item,
        public string $body,
        public TextFormat $format,
    ) {}
}
