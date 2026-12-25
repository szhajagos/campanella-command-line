<?php

declare(strict_types=1);

namespace Campanella\Command;

use Doctrine\DBAL\Connection;

/**
 * The audit trail. It also holds what is needed to undo a command.
 */
final readonly class CommandLog
{
    private const string UNDOABLE = "status = 'succeeded' AND changes <> '[]' AND target_id IS NULL";

    public function __construct(private Connection $connection) {}

    /**
     * @param list<Change> $changes
     */
    public function add(
        Invocation $invocation,
        Actor $actor,
        string $status,
        string $message,
        array $changes = [],
        ?int $targetId = null,
    ): int {
        $flags = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRESERVE_ZERO_FRACTION;
        $this->connection->executeStatement(
            'INSERT INTO command_log (executed_at, actor, source, permission, command, arguments, status, message, changes, target_id)
             VALUES (UTC_TIMESTAMP(6), ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actor->name,
                $actor->source,
                $invocation->definition->permission,
                $invocation->definition->name,
                json_encode((object) $invocation->arguments->values, $flags),
                $status,
                $message,
                json_encode($changes, $flags),
                $targetId,
            ],
        );

        return (int) $this->connection->lastInsertId();
    }

    /**
     * @return list<array<string, string|int>> newest first
     */
    public function latest(int $limit): array
    {
        /** @var list<array<string, string|int>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, DATE_FORMAT(executed_at, '%Y-%m-%d %H:%i:%s') AS time_utc, actor, source, command, arguments,
                    IF(undone = 1, 'undone', status) AS status, message
             FROM command_log ORDER BY id DESC LIMIT " . $limit,
        );

        return $rows;
    }

    /**
     * Finds and locks the entry to undo: the given one, or the last that is still in effect.
     */
    public function toUndo(?int $id): LogEntry
    {
        $entry = $this->find('undone = 0' . ($id === null ? '' : ' AND id = ?') . ' ORDER BY id DESC', $id);

        return $entry ?? throw new CommandError(
            $id === null ? 'There is nothing to undo.' : \sprintf('Entry %d cannot be undone.', $id),
        );
    }

    /**
     * Finds and locks the entry to redo: the given one, or the one that was undone last.
     */
    public function toRedo(?int $id): LogEntry
    {
        $entry = $id === null
            ? $this->find("undone = 1 ORDER BY (SELECT MAX(u.id) FROM command_log u WHERE u.target_id = command_log.id AND u.command = 'undo') DESC", null)
            : $this->find('undone = 1 AND id = ?', $id);

        return $entry ?? throw new CommandError(
            $id === null ? 'There is nothing to redo.' : \sprintf('Entry %d cannot be redone.', $id),
        );
    }

    public function markUndone(int $id, bool $undone): void
    {
        $this->connection->executeStatement('UPDATE command_log SET undone = ? WHERE id = ?', [(int) $undone, $id]);
    }

    private function find(string $condition, ?int $id): ?LogEntry
    {
        /** @var array{id: int, command: string, permission: string, message: string, changes: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, command, permission, message, changes FROM command_log
             WHERE ' . self::UNDOABLE . ' AND ' . $condition . ' LIMIT 1 FOR UPDATE',
            $id === null ? [] : [$id],
        );

        return $row === false ? null : new LogEntry(
            $row['id'],
            $row['command'],
            $row['permission'],
            $row['message'],
            Change::listFromJson($row['changes']),
        );
    }
}
