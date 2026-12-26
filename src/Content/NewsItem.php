<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Chart\Chart;

/**
 * A published article as it appears in a list.
 */
final readonly class NewsItem
{
    /**
     * @param list<Tag>  $tags
     * @param Chart|null $chart the first one of the article, which stands for it in lists
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $lead,
        public \DateTimeImmutable $publishedAt,
        public AiShare $ai,
        public array $tags,
        public ?Chart $chart,
    ) {}
}
