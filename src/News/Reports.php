<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\ChangeRecorder;
use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads the news that has arrived. The commands change only its state, never what it says.
 */
final readonly class Reports
{
    public const string STATE_TABLE = 'news_state';

    /** An article or original that is gone leaves the news as it was before. */
    private const string TABLES = 'news n JOIN news_state s ON s.news_id = n.id
        LEFT JOIN article a ON a.id = s.article_id
        LEFT JOIN news o ON o.id = s.duplicate_of
        LEFT JOIN source q ON q.name = n.source';

    private const int MAXIMUM_NUMBERS = 200;

    public function __construct(private Connection $connection) {}

    /**
     * @param int|null $before only news with a smaller number
     *
     * @return list<Report> the latest arrivals first, without their texts
     */
    public function latest(int $limit, ReportStatus $status = ReportStatus::New, ?string $source = null, ?string $search = null, ?int $before = null): array
    {
        $conditions = [$status->condition()];
        $parameters = [];
        if ($source !== null) {
            $conditions[] = 'n.source = ?';
            $parameters[] = $source;
        }
        if ($before !== null) {
            $conditions[] = 'n.id < ?';
            $parameters[] = $before;
        }
        foreach (preg_split('/\s+/u', $search ?? '', -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $conditions[] = '(n.title LIKE ? OR n.content LIKE ?)';
            $pattern = '%' . addcslashes($word, '%_\\') . '%';
            array_push($parameters, $pattern, $pattern);
        }

        return $this->find("'' AS content", implode(' AND ', $conditions) . ' ORDER BY n.id DESC LIMIT ' . $limit, $parameters);
    }

    /**
     * @return array<string, int> how much news waits, by source
     */
    public function waiting(): array
    {
        /** @var array<string, int> $counts */
        $counts = $this->connection->fetchAllKeyValue(
            'SELECT n.source, COUNT(*) FROM ' . self::TABLES . ' WHERE ' . ReportStatus::New->condition() . ' GROUP BY n.source',
        );

        return $counts;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(int $id): Report
    {
        return $this->find('n.content', 'n.id = ?', [$id])[0]
            ?? throw new CommandError(\sprintf('There is no news number %d. Old news is removed after a while. Try: news list', $id));
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function getLocked(int $id, ChangeRecorder $changes): Report
    {
        $changes->exists(self::STATE_TABLE, ['news_id' => $id]);

        return $this->get($id);
    }

    /**
     * @return list<Report> the others that tell the same, without their texts
     */
    public function same(Report $report): array
    {
        $original = $report->duplicateOf ?? $report->id;

        return $this->find("'' AS content", '(n.id = ? OR s.duplicate_of = ?) AND n.id <> ? ORDER BY n.id', [$original, $original, $report->id]);
    }

    /**
     * Reads the numbers from "12 13" or "12, 13".
     *
     * @return non-empty-list<int>
     */
    public static function numbers(string $text): array
    {
        $numbers = [];
        foreach (preg_split('/[\s,]+/', $text, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $numbers[] = ctype_digit($word) && \strlen($word) < 18
                ? (int) $word
                : throw new CommandError(\sprintf('"%s" is not a number. Give the numbers from the news list, such as "12 13".', $word));
        }
        $numbers = array_values(array_unique($numbers));
        if ($numbers === [] || \count($numbers) > self::MAXIMUM_NUMBERS) {
            throw new CommandError(\sprintf('Give 1 to %d numbers from the news list, such as "12 13".', self::MAXIMUM_NUMBERS));
        }

        return $numbers;
    }

    /**
     * @param list<string|int> $parameters
     *
     * @return list<Report>
     */
    private function find(string $content, string $condition, array $parameters): array
    {
        /** @var list<array{id: int, source: string, source_title: string, title: string, content: string, link: string, published_at: string, corrected_at: string|null, dismissed: int, duplicate_of: int|null, article: string|null, duplicates: int}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT n.id, n.source, COALESCE(q.title, n.source) AS source_title, n.title, ' . $content . ', n.link, n.published_at, n.corrected_at,
                s.dismissed, o.id AS duplicate_of, a.slug AS article,
                (SELECT COUNT(*) FROM news_state d WHERE d.duplicate_of = n.id) AS duplicates
             FROM ' . self::TABLES . ' WHERE ' . $condition,
            $parameters,
        );

        return array_map(static fn(array $row): Report => new Report(
            $row['id'],
            $row['source'],
            $row['source_title'],
            $row['title'],
            $row['content'],
            $row['link'],
            $row['published_at'],
            $row['corrected_at'],
            $row['dismissed'] === 1,
            $row['duplicate_of'],
            $row['article'],
            $row['duplicates'],
        ), $rows);
    }
}
