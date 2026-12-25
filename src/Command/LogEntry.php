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
    ) {}
}
