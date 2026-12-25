<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;

/**
 * A content query with its settings, such as show=latest-news limit=10.
 */
final readonly class Selection
{
    private const int DEFAULT_LIMIT = 10;
    private const int MAXIMUM_LIMIT = 100;

    /**
     * @param int|null    $limit null if the query does not give a list
     * @param string|null $tag   only the articles with this tag
     */
    private function __construct(
        public ContentQuery $query,
        public ?int $limit,
        public ?string $tag,
    ) {}

    public static function fromArguments(Arguments $arguments, Tags $tags): self
    {
        $name = $arguments->text('show');
        $query = ContentQuery::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is nothing to show named "%s". Available: %s.',
            $name,
            implode(', ', array_column(ContentQuery::cases(), 'value')),
        ));

        $tag = $arguments->optionalText('tag');
        if ($tag !== null) {
            if ($query !== ContentQuery::LatestNews) {
                throw new CommandError('Only show=latest-news can be limited to a tag.');
            }
            $tag = $tags->get($tag)->slug;
        }

        $limit = $arguments->optionalInteger('limit');
        if ($query === ContentQuery::Article) {
            return $limit === null ? new self($query, null, null) : throw new CommandError('Only a list can have a limit.');
        }
        $limit ??= self::DEFAULT_LIMIT;
        if ($limit < 1 || $limit > self::MAXIMUM_LIMIT) {
            throw new CommandError(\sprintf('The limit must be between 1 and %d.', self::MAXIMUM_LIMIT));
        }

        return new self($query, $limit, $tag);
    }

    public static function fromColumns(?string $query, ?int $limit, ?string $tag): ?self
    {
        return $query === null ? null : new self(ContentQuery::from($query), $limit, $tag);
    }

    /**
     * @return array{content_query: string, content_limit: int|null, content_tag: string|null}
     */
    public function columns(): array
    {
        return ['content_query' => $this->query->value, 'content_limit' => $this->limit, 'content_tag' => $this->tag];
    }

    public function describe(): string
    {
        return $this->query->value
            . ($this->tag === null ? '' : ' tag=' . $this->tag)
            . ($this->limit === null ? '' : ' limit=' . $this->limit);
    }
}
