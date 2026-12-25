<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class LogEntry
{
    /**
     * @param list<Change> $changes
     */
    public function __construct(
        public int $id,
        public string $command,
        public string $permission,
        public string $message,
        public array $changes,
        public ?int $scriptId,
    ) {}

    /**
     * @param non-empty-list<self> $entries one command, or all of a script
     */
    public static function describe(string $verb, array $entries): string
    {
        $ids = array_column($entries, 'id');

        return \count($entries) === 1
            ? \sprintf('%s: #%d %s (%s)', $verb, $entries[0]->id, $entries[0]->command, $entries[0]->message)
            : \sprintf('%s: the script with %d commands, #%d to #%d', $verb, \count($entries), min($ids), max($ids));
    }
}
