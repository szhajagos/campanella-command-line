<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * What an article said at one point. Revisions are never changed, only added.
 */
final readonly class Revision
{
    /**
     * @param string       $createdAt UTC
     * @param list<Origin> $origins   what the text is based on
     * @param string       $charts    names, separated by spaces
     */
    public function __construct(
        public int $number,
        public string $title,
        public string $lead,
        public string $body,
        public TextFormat $format,
        public string $author,
        public string $createdAt,
        public array $origins,
        public AiShare $ai,
        public string $charts = '',
    ) {}

    /**
     * The part that a new revision can take over, by column.
     *
     * @return array{title: string, lead_text: string, body: string, format: string, sources: string, ai: string, charts: string}
     */
    public function text(): array
    {
        return [
            'title' => $this->title,
            'lead_text' => $this->lead,
            'body' => $this->body,
            'format' => $this->format->value,
            ...ArticleText::origin($this->origins, $this->ai),
            'charts' => $this->charts,
        ];
    }
}
