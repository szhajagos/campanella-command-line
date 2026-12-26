<?php

declare(strict_types=1);

namespace Campanella\Command;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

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
            'INSERT INTO command_log (executed_at, actor, user_id, source, permission, command, arguments, status, message, changes, target_id)
             VALUES (UTC_TIMESTAMP(6), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actor->name,
                $actor->userId,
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
     * Marks entries as one script, which can only be undone as a whole.
     *
     * @param list<int> $ids
     */
    public function joinScript(array $ids): void
    {
        if ($ids !== []) {
            $this->connection->executeStatement(
                'UPDATE command_log SET script_id = ? WHERE id IN (?)',
                [$ids[0], $ids],
                [ParameterType::INTEGER, ArrayParameterType::INTEGER],
            );
        }
    }

    /**
     * @return list<array<string, string|int>> newest first
     */
    public function latest(int $limit): array
    {
        /** @var list<array<string, string|int>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, DATE_FORMAT(executed_at, '%Y-%m-%d %H:%i:%s') AS time_utc, actor, source, COALESCE(script_id, '') AS script, command, arguments,
                    IF(undone = 1, 'undone', status) AS status, message
             FROM command_log ORDER BY id DESC LIMIT " . $limit,
        );

        return $rows;
    }

    /**
     * What an AI user changed without asking. Approved proposals have another source and do not count.
     */
    public function changesInLastHour(int $userId): int
    {
        /** @var int $count */
        $count = $this->connection->fetchOne(
            "SELECT COUNT(*) FROM command_log
             WHERE user_id = ? AND source = ? AND status = 'succeeded' AND executed_at > UTC_TIMESTAMP(6) - INTERVAL 1 HOUR",
            [$userId, Actor::MCP],
        );

        return $count;
    }

    /**
     * Finds and locks what to undo: the given entry, or the last that is still in effect.
     * If it belongs to a script, the whole script.
     *
     * @return non-empty-list<LogEntry> newest first
     */
    public function toUndo(?int $id): array
    {
        $entry = $this->find('undone = 0' . ($id === null ? '' : ' AND id = ?') . ' ORDER BY id DESC LIMIT 1', $id)[0]
            ?? throw new CommandError($id === null ? 'There is nothing to undo.' : \sprintf('Entry %d cannot be undone.', $id));

        return $this->script($entry, 'undone = 0 AND script_id = ? ORDER BY id DESC');
    }

    /**
     * Finds and locks what to redo: the given entry, or the one that was undone last.
     * If it belongs to a script, the whole script.
     *
     * @return non-empty-list<LogEntry> oldest first
     */
    public function toRedo(?int $id): array
    {
        $entry = ($id === null
            ? $this->find("undone = 1 ORDER BY (SELECT MAX(u.id) FROM command_log u WHERE u.target_id = command_log.id AND u.command = 'undo') DESC LIMIT 1", null)
            : $this->find('undone = 1 AND id = ?', $id))[0]
            ?? throw new CommandError($id === null ? 'There is nothing to redo.' : \sprintf('Entry %d cannot be redone.', $id));

        return $this->script($entry, 'undone = 1 AND script_id = ? ORDER BY id');
    }

    public function markUndone(int $id, bool $undone): void
    {
        $this->connection->executeStatement('UPDATE command_log SET undone = ? WHERE id = ?', [(int) $undone, $id]);
    }

    /**
     * @return non-empty-list<LogEntry> the entry, or all of its script
     */
    private function script(LogEntry $entry, string $condition): array
    {
        $entries = $entry->scriptId === null ? [] : $this->find($condition, $entry->scriptId);

        return $entries === [] ? [$entry] : $entries;
    }

    /**
     * @return list<LogEntry>
     */
    private function find(string $condition, ?int $id): array
    {
        /** @var list<array{id: int, command: string, permission: string, message: string, changes: string, script_id: int|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, command, permission, message, changes, script_id FROM command_log
             WHERE ' . self::UNDOABLE . ' AND ' . $condition . ' FOR UPDATE',
            $id === null ? [] : [$id],
        );

        return array_map(static fn(array $row): LogEntry => new LogEntry(
            $row['id'],
            $row['command'],
            $row['permission'],
            $row['message'],
            Change::listFromJson($row['changes']),
            $row['script_id'],
        ), $rows);
    }
}
