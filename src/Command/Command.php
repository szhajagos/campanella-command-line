<?php

declare(strict_types=1);

namespace Campanella\Command;

interface Command
{
    public function definition(): Definition;

    /**
     * Runs inside a database transaction. Every change must go through
     * the change recorder of the context; that is what makes it undoable.
     *
     * @throws CommandError when the command cannot be carried out
     */
    public function execute(Arguments $arguments, Context $context): Outcome;
}
