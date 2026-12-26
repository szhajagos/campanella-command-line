<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Chart\Chart;

/**
 * A published article with its full text.
 */
final readonly class PublishedArticle
{
    /**
     * @param list<Origin> $origins
     * @param list<Chart>  $charts
     */
    public function __construct(
        public NewsItem $item,
        public string $body,
        public TextFormat $format,
        public array $origins,
        public array $charts,
    ) {}
}
