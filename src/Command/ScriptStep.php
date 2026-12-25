<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * One command of a script.
 */
final readonly class ScriptStep
{
    public function __construct(
        public int $line,
        public Invocation $invocation,
    ) {}
}
