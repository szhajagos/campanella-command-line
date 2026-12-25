<?php

declare(strict_types=1);

namespace Campanella\Content;

final readonly class Article
{
    /**
     * @param int|null    $publishedRevision number of the revision that visitors see; null for a draft
     * @param string|null $publishedAt       UTC time of the first publication; null for a draft
     */
    public function __construct(
        public int $id,
        public string $slug,
        public int $latestRevision,
        public ?int $publishedRevision,
        public ?string $publishedAt,
    ) {}

    public function status(): string
    {
        return match ($this->publishedRevision) {
            null => 'draft',
            $this->latestRevision => 'published',
            default => 'published, with a newer draft',
        };
    }
}
