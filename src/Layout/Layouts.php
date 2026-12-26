<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\CommandError;
use Campanella\Content\Selection;
use Doctrine\DBAL\Connection;

/**
 * Reads layouts. Changes are made by the commands.
 */
final readonly class Layouts
{
    public function __construct(private Connection $connection) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn('SELECT name FROM layout ORDER BY name');

        return $names;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $name): Layout
    {
        if ($this->connection->fetchOne('SELECT 1 FROM layout WHERE name = ?', [$name]) === false) {
            throw new CommandError(\sprintf('There is no layout named "%s".', $name));
        }

        /** @var list<array{id: int, name: string}> $regions */
        $regions = $this->connection->fetchAllAssociative(
            'SELECT id, name FROM region WHERE layout = ? ORDER BY position, id',
            [$name],
        );
        /** @var list<array{id: int, region_id: int, width: int}> $columns */
        $columns = $this->connection->fetchAllAssociative(
            'SELECT c.id, c.region_id, c.width FROM layout_column c JOIN region r ON r.id = c.region_id
             WHERE r.layout = ? ORDER BY c.position, c.id',
            [$name],
        );
        /** @var list<array{id: int, region_id: int, column_id: int|null, type: string, content: string, content_query: string|null, content_limit: int|null, content_tag: string|null, menu: string|null, chart: string|null}> $blocks */
        $blocks = $this->connection->fetchAllAssociative(
            'SELECT b.id, b.region_id, b.column_id, b.type, b.content, b.content_query, b.content_limit, b.content_tag, b.menu, b.chart FROM block b JOIN region r ON r.id = b.region_id
             WHERE r.layout = ? ORDER BY b.position, b.id',
            [$name],
        );

        $regionBlocks = $columnBlocks = $regionColumns = [];
        foreach ($blocks as $row) {
            $block = new Block(
                $row['id'],
                BlockType::from($row['type']),
                $row['content'],
                Selection::fromColumns($row['content_query'], $row['content_limit'], $row['content_tag']),
                $row['menu'],
                $row['chart'],
            );
            if ($row['column_id'] === null) {
                $regionBlocks[$row['region_id']][] = $block;
            } else {
                $columnBlocks[$row['column_id']][] = $block;
            }
        }
        foreach ($columns as $row) {
            $number = \count($regionColumns[$row['region_id']] ?? []) + 1;
            $regionColumns[$row['region_id']][] = new Column($row['id'], $number, $row['width'], $columnBlocks[$row['id']] ?? []);
        }

        return new Layout($name, array_map(
            static fn(array $row): Region => new Region(
                $row['id'],
                $row['name'],
                $regionBlocks[$row['id']] ?? [],
                $regionColumns[$row['id']] ?? [],
            ),
            $regions,
        ));
    }

    /**
     * The only layout that has this region.
     *
     * @throws CommandError when there is none or more than one
     */
    public function withRegion(string $region): Layout
    {
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn('SELECT layout FROM region WHERE name = ? ORDER BY layout', [$region]);

        return match (\count($names)) {
            0 => throw new CommandError(\sprintf('No layout has a region named "%s".', $region)),
            1 => $this->get($names[0]),
            default => throw new CommandError(\sprintf(
                'More than one layout has a region named "%s". Add layout=<name>, one of: %s.',
                $region,
                implode(', ', $names),
            )),
        };
    }

    /**
     * @throws CommandError when the block does not exist
     */
    public function withBlock(int $id): Layout
    {
        /** @var string|false $name */
        $name = $this->connection->fetchOne('SELECT r.layout FROM block b JOIN region r ON r.id = b.region_id WHERE b.id = ?', [$id]);

        return $name === false
            ? throw new CommandError(\sprintf('There is no block with the id %d.', $id))
            : $this->get($name);
    }

    /**
     * The position after the last one.
     *
     * @param array<string, string|int|null> $owner columns that select the siblings
     */
    public function nextPosition(string $table, array $owner): int
    {
        $query = $this->connection->createQueryBuilder()->select('COALESCE(MAX(position), 0) + 1')->from($table);
        foreach ($owner as $column => $value) {
            $query->andWhere($column . ' <=> ' . $query->createNamedParameter($value));
        }
        $position = $query->executeQuery()->fetchOne();

        return is_numeric($position) ? (int) $position : 1;
    }
}
