<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * The result of a command that went through the bus.
 */
final readonly class Execution
{
    /**
     * @param list<Change> $changes
     * @param int|null     $logId   null for read-only commands and dry runs
     */
    public function __construct(
        public Outcome $outcome,
        public array $changes,
        public bool $dryRun,
        public ?int $logId,
    ) {}

    /**
     * The message with the log id, which undo needs.
     */
    public function message(): string
    {
        return ($this->logId === null || $this->outcome->message === '' ? '' : "#$this->logId ") . $this->outcome->message;
    }
}
