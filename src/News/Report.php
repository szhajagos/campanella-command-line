<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * A news item that has arrived, with what became of it.
 */
final readonly class Report
{
    /**
     * @param string      $sourceTitle name of the source for readers
     * @param string      $publishedAt UTC
     * @param string|null $correctedAt UTC time when the source changed it
     * @param int|null    $duplicateOf number of the news item that tells the same
     * @param string|null $article     name of the article that is based on it
     * @param int         $duplicates  how many others tell the same
     */
    public function __construct(
        public int $id,
        public string $source,
        public string $sourceTitle,
        public string $title,
        public string $text,
        public string $link,
        public string $publishedAt,
        public ?string $correctedAt,
        public bool $dismissed,
        public ?int $duplicateOf,
        public ?string $article,
        public int $duplicates,
    ) {}

    public function status(): string
    {
        return match (true) {
            $this->article !== null => 'used in ' . $this->article,
            $this->dismissed => 'dismissed',
            $this->duplicateOf !== null => 'duplicate of ' . $this->duplicateOf,
            default => 'new',
        };
    }
}
