<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * A published article as it appears in a list.
 */
final readonly class NewsItem
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $lead,
        public \DateTimeImmutable $publishedAt,
        public AiShare $ai,
    ) {}
}
