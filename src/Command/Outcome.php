<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * What a command has to say after it ran.
 */
final readonly class Outcome
{
    /**
     * @param list<array<string, string|int>> $rows     a table to show, one array per line
     * @param int|null                        $targetId the log entry that the command undid or redid
     * @param bool                            $fromOutside whether it contains texts that nobody here wrote
     */
    public function __construct(
        public string $message,
        public array $rows = [],
        public ?int $targetId = null,
        public bool $fromOutside = false,
    ) {}
}
