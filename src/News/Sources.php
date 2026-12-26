<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\ChangeRecorder;
use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads the news sources. The commands change them; only the outcome of a visit is written here,
 * apart from the source itself, so that it does not get in the way of undo.
 */
final readonly class Sources
{
    public const string TABLE = 'source';

    private const int MAXIMUM_ERROR = 300;

    public function __construct(private Connection $connection) {}

    /**
     * @return list<Source>
     */
    public function all(): array
    {
        return $this->find('');
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $name): Source
    {
        return $this->find('WHERE s.name = ?', [$name])[0]
            ?? throw new CommandError(\sprintf('There is no source named "%s". Try: source list', $name));
    }

    /**
     * Keeps others from changing the source until the end of the transaction.
     *
     * @throws CommandError when it does not exist
     */
    public function getLocked(string $name, ChangeRecorder $changes): Source
    {
        $changes->exists(self::TABLE, ['name' => $name]);

        return $this->get($name);
    }

    public function succeeded(Source $source, string $etag = '', string $modified = ''): void
    {
        $this->remember($source, [
            'visited' => $source->identity(),
            'etag' => $etag,
            'modified' => $modified,
            'tried_at' => gmdate('Y-m-d H:i:s'),
            'succeeded_at' => gmdate('Y-m-d H:i:s'),
            'failures' => 0,
            'error' => '',
        ]);
    }

    public function failed(Source $source, string $error): void
    {
        $this->remember($source, [
            'visited' => $source->identity(),
            ...($source->visited === $source->identity() ? [] : ['etag' => '', 'modified' => '']),
            'tried_at' => gmdate('Y-m-d H:i:s'),
            'failures' => $source->failures + 1,
            'error' => mb_substr(PlainText::line($error), 0, self::MAXIMUM_ERROR),
        ]);
    }

    /**
     * @param array<string, string|int> $values
     */
    private function remember(Source $source, array $values): void
    {
        // The source may have been removed while its news was on the way.
        $this->connection->executeStatement(
            'INSERT IGNORE INTO source_state (source) SELECT name FROM source WHERE name = ?',
            [$source->name],
        );
        $this->connection->update('source_state', $values, ['source' => $source->name]);
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Source>
     */
    private function find(string $condition, array $parameters = []): array
    {
        /** @var list<array{name: string, type: string, title: string, address: string, minutes: int, header: string, fields: string, paused: int, visited: string|null, etag: string|null, modified: string|null, tried_at: string|null, succeeded_at: string|null, failures: int|null, error: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT s.*, t.visited, t.etag, t.modified, t.tried_at, t.succeeded_at, t.failures, t.error
             FROM source s LEFT JOIN source_state t ON t.source = s.name ' . $condition . ' ORDER BY s.name',
            $parameters,
        );

        return array_map(static fn(array $row): Source => new Source(
            $row['name'],
            SourceType::from($row['type']),
            $row['title'],
            $row['address'],
            $row['minutes'],
            $row['header'],
            Fields::parse($row['fields']),
            $row['paused'] === 1,
            $row['visited'] ?? '',
            $row['etag'] ?? '',
            $row['modified'] ?? '',
            self::time($row['tried_at']),
            self::time($row['succeeded_at']),
            $row['failures'] ?? 0,
            $row['error'] ?? '',
        ), $rows);
    }

    private static function time(?string $time): ?\DateTimeImmutable
    {
        return $time === null ? null : new \DateTimeImmutable($time, new \DateTimeZone('UTC'));
    }
}
