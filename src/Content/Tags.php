<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads tags. Changes are made by the commands.
 */
final readonly class Tags
{
    public const string TABLE = 'tag';
    public const string ARTICLE_TABLE = 'article_tag';

    public function __construct(private Connection $connection) {}

    public function find(string $slug): ?Tag
    {
        /** @var array{slug: string, name: string}|false $row */
        $row = $this->connection->fetchAssociative('SELECT slug, name FROM tag WHERE slug = ?', [$slug]);

        return $row === false ? null : new Tag($row['slug'], $row['name']);
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $slug): Tag
    {
        return $this->find($slug) ?? throw new CommandError(\sprintf('There is no tag "%s". Try: tag list', $slug));
    }

    /**
     * @return list<array{tag: string, name: string, articles: int}>
     */
    public function all(): array
    {
        /** @var list<array{tag: string, name: string, articles: int}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT t.slug AS tag, t.name, COUNT(a.article_id) AS articles
             FROM tag t LEFT JOIN article_tag a ON a.tag = t.slug GROUP BY t.slug, t.name ORDER BY t.name, t.slug',
        );

        return $rows;
    }

    /**
     * @return list<Tag>
     */
    public function ofArticle(int $articleId): array
    {
        /** @var list<array{slug: string, name: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT t.slug, t.name FROM tag t JOIN article_tag a ON a.tag = t.slug WHERE a.article_id = ? ORDER BY t.name, t.slug',
            [$articleId],
        );

        return array_map(static fn(array $row): Tag => new Tag($row['slug'], $row['name']), $rows);
    }

    /**
     * @return list<int> ids of the articles
     */
    public function articlesWith(string $slug): array
    {
        /** @var list<int> $ids */
        $ids = $this->connection->fetchFirstColumn('SELECT article_id FROM article_tag WHERE tag = ? ORDER BY article_id', [$slug]);

        return $ids;
    }

    public static function checkName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return $name !== '' && mb_strlen($name) <= 100
            ? $name
            : throw new CommandError('The name of a tag must be 1 to 100 characters long.');
    }
}
