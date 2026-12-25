<?php

declare(strict_types=1);

namespace Campanella\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * Writes to the database and remembers each row as it was before and after.
 *
 * @phpstan-import-type Row from Change
 */
final class ChangeRecorder
{
    /** @var list<Change> */
    public private(set) array $changes = [];

    public function __construct(private readonly Connection $connection) {}

    /**
     * Creates a row that must not exist yet.
     *
     * @param array<string, string|int> $key
     * @param Row                       $values
     */
    public function create(string $table, array $key, array $values): void
    {
        if ($this->exists($table, $key)) {
            throw self::duplicate($table, $key);
        }
        $this->write($table, $key, null, $values);
    }

    /**
     * Creates a row whose "id" column is filled by the database.
     *
     * @param Row $values
     */
    public function createWithId(string $table, array $values): int
    {
        $this->connection->insert($this->connection->quoteSingleIdentifier($table), $this->quoteColumns($values));
        $id = (int) $this->connection->lastInsertId();
        $this->changes[] = new Change($table, ['id' => $id], null, $this->read($table, ['id' => $id]));

        return $id;
    }

    /**
     * @param array<string, string|int> $key
     */
    public function exists(string $table, array $key): bool
    {
        return $this->read($table, $key) !== null;
    }

    /**
     * Creates the row, or updates the given columns if it exists.
     *
     * @param array<string, string|int> $key
     * @param Row                       $values
     */
    public function put(string $table, array $key, array $values): void
    {
        $before = $this->read($table, $key);
        $this->write($table, $key, $before, $values);
    }

    /**
     * @param array<string, string|int> $key
     */
    public function delete(string $table, array $key): void
    {
        $this->write($table, $key, $this->read($table, $key), null);
    }

    /**
     * Repeats recorded changes, but only if nothing else touched the rows in the meantime.
     *
     * @param list<Change> $changes
     */
    public function apply(array $changes): void
    {
        foreach ($changes as $change) {
            $current = $this->read($change->table, $change->key);
            if ($current !== $change->before) {
                throw new CommandError(\sprintf(
                    'A later command changed the same thing (%s %s). Undo that one first.',
                    $change->table,
                    implode(', ', $change->key),
                ));
            }
            $this->write($change->table, $change->key, $current, $change->after);
        }
    }

    /**
     * @param array<string, string|int> $key
     * @param Row|null                  $before
     * @param Row|null                  $values
     */
    private function write(string $table, array $key, ?array $before, ?array $values): void
    {
        $quotedTable = $this->connection->quoteSingleIdentifier($table);

        try {
            if ($values === null) {
                if ($before !== null) {
                    $this->connection->delete($quotedTable, $this->quoteColumns($key));
                }
            } elseif ($before === null) {
                $this->connection->insert($quotedTable, $this->quoteColumns([...$values, ...$key]));
            } elseif ($values !== []) {
                $this->connection->update($quotedTable, $this->quoteColumns($values), $this->quoteColumns($key));
            }
        } catch (ForeignKeyConstraintViolationException $exception) {
            throw new CommandError(\sprintf(
                $values === null
                    ? 'The %s %s cannot be removed, because something still belongs to it. Remove that first.'
                    : 'The %s %s cannot be restored, because something it belongs to is missing.',
                str_replace('_', ' ', $table),
                implode(', ', $key),
            ), previous: $exception);
        } catch (UniqueConstraintViolationException) {
            throw self::duplicate($table, $key);
        }

        $after = $this->read($table, $key);
        if ($after !== $before) {
            $this->changes[] = new Change($table, $key, $before, $after);
        }
    }

    /**
     * @param array<string, string|int> $key
     */
    private static function duplicate(string $table, array $key): CommandError
    {
        return new CommandError(\sprintf(
            'The %s %s already exists, or there is one that means the same.',
            str_replace('_', ' ', $table),
            implode(', ', $key),
        ));
    }

    /**
     * Reads and locks a row until the end of the transaction.
     *
     * @param array<string, string|int> $key
     *
     * @return Row|null
     */
    private function read(string $table, array $key): ?array
    {
        $conditions = array_map(static fn(string $column): string => $column . ' = ?', array_keys($this->quoteColumns($key)));
        /** @var Row|false $row */
        $row = $this->connection->fetchAssociative(
            \sprintf(
                'SELECT * FROM %s WHERE %s FOR UPDATE',
                $this->connection->quoteSingleIdentifier($table),
                implode(' AND ', $conditions),
            ),
            array_values($key),
        );

        return $row === false ? null : $row;
    }

    /**
     * @template T
     *
     * @param array<string, T> $values
     *
     * @return array<string, T>
     */
    private function quoteColumns(array $values): array
    {
        $quoted = [];
        foreach ($values as $column => $value) {
            $quoted[$this->connection->quoteSingleIdentifier($column)] = $value;
        }

        return $quoted;
    }
}
