<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\User;
use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * The approval queue.
 *
 * Its rows are not recorded for undo: that would open a decided proposal again
 * without reversing its commands, which have log entries of their own.
 */
final readonly class Proposals
{
    /** Keeps an assistant that runs wild from burying the useful proposals. */
    private const int MAXIMUM_PENDING = 50;
    private const int MAXIMUM_NOTE = 1000;

    private const string SELECT = 'SELECT p.id, u.name AS user, p.created_at, p.commands, p.note, p.preview, p.status, p.decided_by, p.decided_at, p.answer
        FROM proposal p JOIN user u ON u.id = p.user_id ';

    public function __construct(private Connection $connection) {}

    public function add(User $user, string $commands, string $note, string $preview): int
    {
        $pending = $this->connection->fetchOne('SELECT COUNT(*) FROM proposal WHERE status = ? AND user_id = ?', [Proposal::PENDING, $user->id]);
        if ($pending >= self::MAXIMUM_PENDING) {
            throw new CommandError(\sprintf('%d proposals are waiting for a decision already. Ask the person to look at them first.', self::MAXIMUM_PENDING));
        }
        $this->connection->executeStatement(
            'INSERT INTO proposal (user_id, created_at, commands, note, preview) VALUES (?, UTC_TIMESTAMP(), ?, ?, ?)',
            [$user->id, $commands, mb_substr($note, 0, self::MAXIMUM_NOTE), $preview],
        );

        return (int) $this->connection->lastInsertId();
    }

    public function get(int $id): Proposal
    {
        return $this->select('WHERE p.id = ?', $id)[0] ?? throw self::unknown($id);
    }

    /**
     * @return list<Proposal> oldest first, because later ones may build on them
     */
    public function pending(): array
    {
        return $this->select('WHERE p.status = ? ORDER BY p.id', Proposal::PENDING);
    }

    /**
     * @return list<Proposal> newest first
     */
    public function latest(int $limit): array
    {
        return $this->select('ORDER BY p.id DESC LIMIT ' . $limit);
    }

    public function countPending(): int
    {
        /** @var int $count */
        $count = $this->connection->fetchOne('SELECT COUNT(*) FROM proposal WHERE status = ?', [Proposal::PENDING]);

        return $count;
    }

    /**
     * Call it inside a transaction. The row stays locked, so nothing can be decided twice.
     *
     * @throws CommandError when it was decided already
     */
    public function decide(int $id, string $status, Actor $by, string $answer = ''): Proposal
    {
        $current = $this->connection->fetchOne('SELECT status FROM proposal WHERE id = ? FOR UPDATE', [$id]);
        if ($current === false) {
            throw self::unknown($id);
        }
        if ($current !== Proposal::PENDING) {
            throw new CommandError(\sprintf('Proposal %d is decided already. See: proposal show %1$d', $id));
        }
        $this->connection->executeStatement(
            'UPDATE proposal SET status = ?, decided_at = UTC_TIMESTAMP(), decided_by = ?, answer = ? WHERE id = ?',
            [$status, $by->name, mb_substr($answer, 0, self::MAXIMUM_NOTE), $id],
        );

        return $this->get($id);
    }

    private static function unknown(int $id): CommandError
    {
        return new CommandError(\sprintf('There is no proposal %d. Try: proposal list', $id));
    }

    /**
     * @return list<Proposal>
     */
    private function select(string $condition, string|int ...$values): array
    {
        /** @var list<array{id: int, user: string, created_at: string, commands: string, note: string, preview: string, status: string, decided_by: string|null, decided_at: string|null, answer: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(self::SELECT . $condition, array_values($values));

        return array_map(static fn(array $row): Proposal => new Proposal(
            $row['id'],
            $row['user'],
            $row['created_at'],
            $row['commands'],
            $row['note'],
            $row['preview'],
            $row['status'],
            $row['decided_by'],
            $row['decided_at'],
            $row['answer'],
        ), $rows);
    }
}
