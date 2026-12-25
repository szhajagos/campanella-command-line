<?php

declare(strict_types=1);

namespace Campanella\Command;

use Doctrine\DBAL\Connection;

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

        if ($values === null) {
            if ($before !== null) {
                $this->connection->delete($quotedTable, $this->quoteColumns($key));
            }
        } elseif ($before === null) {
            $this->connection->insert($quotedTable, $this->quoteColumns([...$values, ...$key]));
        } elseif ($values !== []) {
            $this->connection->update($quotedTable, $this->quoteColumns($values), $this->quoteColumns($key));
        }

        $after = $this->read($table, $key);
        if ($after !== $before) {
            $this->changes[] = new Change($table, $key, $before, $after);
        }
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
