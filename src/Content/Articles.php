<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Chart\Chart;
use Campanella\Chart\Charts;
use Campanella\Command\ChangeRecorder;
use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads articles. Changes are made by the commands.
 */
final readonly class Articles
{
    public const string TABLE = 'article';
    public const string REVISION_TABLE = 'article_revision';

    public function __construct(private Connection $connection, private Tags $tags, private Charts $charts) {}

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $slug): Article
    {
        return $this->find('WHERE slug = ?', [$slug])[0]
            ?? throw new CommandError(\sprintf('There is no article named "%s". Try: article list', $slug));
    }

    /**
     * Keeps others from changing the article until the end of the transaction.
     *
     * @throws CommandError when it does not exist
     */
    public function getLocked(string $slug, ChangeRecorder $changes): Article
    {
        // The first read of a transaction decides what the later ones see, so the lock has to come first.
        $changes->exists(self::TABLE, ['slug' => $slug]);

        return $this->get($slug);
    }

    public function exists(string $slug): bool
    {
        return $this->connection->fetchOne('SELECT 1 FROM article WHERE slug = ?', [$slug]) !== false;
    }

    /**
     * @return list<array{Article, Revision}> the newest articles with their latest revision
     */
    public function newest(int $limit): array
    {
        $articles = $this->find('ORDER BY id DESC LIMIT ' . $limit);

        return array_map(fn(Article $article): array => [$article, $this->revision($article, $article->latestRevision)], $articles);
    }

    /**
     * @return array{all: int, published: int}
     */
    public function counts(): array
    {
        /** @var array{all: int, published: int} $counts */
        $counts = $this->connection->fetchAssociative('SELECT COUNT(*) AS `all`, COUNT(published_revision) AS published FROM article');

        return $counts;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function revision(Article $article, int $number): Revision
    {
        /** @var array{number: int, title: string, lead_text: string, body: string, format: string, author: string, created_at: string, sources: string, ai: string, charts: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT number, title, lead_text, body, format, author, created_at, sources, ai, charts FROM article_revision WHERE article_id = ? AND number = ?',
            [$article->id, $number],
        );
        if ($row === false) {
            throw new CommandError(\sprintf('The article "%s" has no revision %d. Try: article revisions %1$s', $article->slug, $number));
        }

        return new Revision(
            $row['number'],
            $row['title'],
            $row['lead_text'],
            $row['body'],
            TextFormat::from($row['format']),
            $row['author'],
            $row['created_at'],
            Origin::listFromJson($row['sources']),
            AiShare::from($row['ai']),
            $row['charts'],
        );
    }

    /**
     * @return list<array{id: int, number: int, title: string, author: string, created_at: string, ai: string}> newest first
     */
    public function revisions(Article $article): array
    {
        /** @var list<array{id: int, number: int, title: string, author: string, created_at: string, ai: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, number, title, author, created_at, ai FROM article_revision WHERE article_id = ? ORDER BY number DESC',
            [$article->id],
        );

        return $rows;
    }

    /**
     * @param string|null $tag only the articles with this tag
     *
     * @return list<NewsItem> newest first
     */
    public function latestNews(int $limit, ?string $tag = null): array
    {
        /** @var list<array{id: int, slug: string, title: string, lead_text: string, published_at: string, ai: string, charts: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT a.id, a.slug, r.title, r.lead_text, a.published_at, r.ai, r.charts
             FROM article a JOIN article_revision r ON r.article_id = a.id AND r.number = a.published_revision'
            . ($tag === null ? '' : ' JOIN article_tag t ON t.article_id = a.id AND t.tag = ?')
            . ' ORDER BY a.published_at DESC, a.id DESC LIMIT ' . $limit,
            $tag === null ? [] : [$tag],
        );

        return $this->newsItems($rows);
    }

    /**
     * What visitors may see of an article, or null if that is nothing.
     */
    public function published(string $slug): ?PublishedArticle
    {
        /** @var array{id: int, slug: string, title: string, lead_text: string, published_at: string, ai: string, charts: string, body: string, format: string, sources: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT a.id, a.slug, r.title, r.lead_text, a.published_at, r.ai, r.charts, r.body, r.format, r.sources
             FROM article a JOIN article_revision r ON r.article_id = a.id AND r.number = a.published_revision
             WHERE a.slug = ?',
            [$slug],
        );

        if ($row === false) {
            return null;
        }
        $names = self::chartNames($row['charts']);
        $charts = $this->charts->named($names);

        return new PublishedArticle(
            $this->newsItems([$row])[0],
            $row['body'],
            TextFormat::from($row['format']),
            Origin::listFromJson($row['sources']),
            // An old revision can name a chart that is gone.
            array_values(array_filter(array_map(static fn(string $name): ?Chart => $charts[$name] ?? null, $names))),
        );
    }

    /**
     * @param list<array{id: int, slug: string, title: string, lead_text: string, published_at: string, ai: string, charts: string, ...}> $rows
     *
     * @return list<NewsItem>
     */
    private function newsItems(array $rows): array
    {
        $tags = $this->tags->ofArticles(array_column($rows, 'id'));
        $charts = $this->charts->named(array_merge(...array_map(static fn(array $row): array => \array_slice(self::chartNames($row['charts']), 0, 1), $rows)));

        return array_map(static fn(array $row): NewsItem => new NewsItem(
            $row['slug'],
            $row['title'],
            $row['lead_text'],
            new \DateTimeImmutable($row['published_at'], new \DateTimeZone('UTC')),
            AiShare::from($row['ai']),
            $tags[$row['id']] ?? [],
            $charts[self::chartNames($row['charts'])[0] ?? ''] ?? null,
        ), $rows);
    }

    /**
     * @return list<string>
     */
    private static function chartNames(string $charts): array
    {
        return $charts === '' ? [] : explode(' ', $charts);
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Article>
     */
    private function find(string $condition, array $parameters = []): array
    {
        /** @var list<array{id: int, slug: string, latest_revision: int, published_revision: int|null, published_at: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, slug, latest_revision, published_revision, published_at FROM article ' . $condition,
            $parameters,
        );

        return array_map(static fn(array $row): Article => new Article(
            $row['id'],
            $row['slug'],
            $row['latest_revision'],
            $row['published_revision'],
            $row['published_at'],
        ), $rows);
    }
}
