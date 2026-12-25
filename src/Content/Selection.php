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
     * @param int|null $limit null if the query does not give a list
     */
    private function __construct(
        public ContentQuery $query,
        public ?int $limit,
    ) {}

    public static function fromArguments(Arguments $arguments): self
    {
        $name = $arguments->text('show');
        $query = ContentQuery::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is nothing to show named "%s". Available: %s.',
            $name,
            implode(', ', array_column(ContentQuery::cases(), 'value')),
        ));

        $limit = $arguments->optionalInteger('limit');
        if ($query === ContentQuery::Article) {
            return $limit === null ? new self($query, null) : throw new CommandError('Only a list can have a limit.');
        }
        $limit ??= self::DEFAULT_LIMIT;
        if ($limit < 1 || $limit > self::MAXIMUM_LIMIT) {
            throw new CommandError(\sprintf('The limit must be between 1 and %d.', self::MAXIMUM_LIMIT));
        }

        return new self($query, $limit);
    }

    public static function fromColumns(?string $query, ?int $limit): ?self
    {
        return $query === null ? null : new self(ContentQuery::from($query), $limit);
    }

    /**
     * @return array{content_query: string, content_limit: int|null}
     */
    public function columns(): array
    {
        return ['content_query' => $this->query->value, 'content_limit' => $this->limit];
    }

    public function describe(): string
    {
        return $this->query->value . ($this->limit === null ? '' : ' limit=' . $this->limit);
    }
}
