<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Has the last word on what a command changed, before it takes effect.
 */
interface ChangeGuard
{
    /**
     * Runs inside the transaction, after the changes were made.
     *
     * @param list<Change> $changes
     *
     * @throws AccessDenied to roll everything back
     */
    public function check(Actor $actor, array $changes): void;
}
