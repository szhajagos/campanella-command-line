<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\CommandError;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Reads charts. Changes are made by the commands.
 *
 * @phpstan-type ChartRow array{name: string, type: string, title: string, subtitle: string, data: string, unit: string, highlight: string, source: string, link: string}
 */
final readonly class Charts
{
    public const string TABLE = 'chart';
    private const string COLUMNS = 'name, type, title, subtitle, data, unit, highlight, source, link';

    public function __construct(private Connection $connection) {}

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $name): Chart
    {
        return $this->named([$name])[$name]
            ?? throw new CommandError(\sprintf('There is no chart named "%s". Try: chart list', $name));
    }

    /**
     * @return list<Chart>
     */
    public function all(): array
    {
        /** @var list<ChartRow> $rows */
        $rows = $this->connection->fetchAllAssociative('SELECT ' . self::COLUMNS . ' FROM chart ORDER BY name');

        return array_map(self::chart(...), $rows);
    }

    /**
     * @param list<string> $names
     *
     * @return array<string, Chart> those that exist, by name
     */
    public function named(array $names): array
    {
        if ($names === []) {
            return [];
        }
        /** @var list<ChartRow> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT ' . self::COLUMNS . ' FROM chart WHERE name IN (?)',
            [$names],
            [ArrayParameterType::STRING],
        );

        return array_column(array_map(self::chart(...), $rows), null, 'name');
    }

    /**
     * @return list<string> the articles whose newest or published revision shows it
     */
    public function articlesWith(string $name): array
    {
        /** @var list<string> $slugs */
        $slugs = $this->connection->fetchFirstColumn(
            "SELECT DISTINCT a.slug FROM article a
             JOIN article_revision r ON r.article_id = a.id AND r.number IN (a.latest_revision, a.published_revision)
             WHERE FIND_IN_SET(?, REPLACE(r.charts, ' ', ',')) > 0 ORDER BY a.slug",
            [$name],
        );

        return $slugs;
    }

    /**
     * @return list<int> ids of the blocks that show it
     */
    public function blocksWith(string $name): array
    {
        /** @var list<int> $ids */
        $ids = $this->connection->fetchFirstColumn('SELECT id FROM block WHERE chart = ? ORDER BY id', [$name]);

        return $ids;
    }

    /**
     * @param ChartRow $row
     */
    private static function chart(array $row): Chart
    {
        return new Chart(
            $row['name'],
            ChartType::from($row['type']),
            $row['title'],
            $row['subtitle'],
            $row['data'],
            $row['unit'],
            $row['highlight'],
            $row['source'],
            $row['link'],
        );
    }
}
