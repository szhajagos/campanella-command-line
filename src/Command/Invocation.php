<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * A command that was found and whose arguments are valid.
 */
final readonly class Invocation
{
    public function __construct(
        public Command $command,
        public Definition $definition,
        public Arguments $arguments,
    ) {}
}
