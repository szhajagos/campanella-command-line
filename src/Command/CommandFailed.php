<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Carries an error out of the transaction together with what the log needs to know.
 *
 * @internal to the command bus; others see the CommandError
 */
final class CommandFailed extends \RuntimeException
{
    /**
     * @param int|null $scriptLine null outside scripts
     */
    public function __construct(
        public readonly Invocation $invocation,
        public readonly Actor $actor,
        public readonly CommandError $reason,
        private readonly ?int $scriptLine = null,
    ) {
        parent::__construct($reason->getMessage(), previous: $reason);
    }

    public function forUser(): CommandError
    {
        return $this->scriptLine === null
            ? $this->reason
            : new CommandError(\sprintf("Line %d: %s\nNothing was changed.", $this->scriptLine, $this->reason->getMessage()), previous: $this->reason);
    }
}
