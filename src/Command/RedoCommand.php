<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class RedoCommand implements Command
{
    public function __construct(private CommandLog $log) {}

    public function definition(): Definition
    {
        return new Definition('redo', 'redo {id}', 'Repeats the last undone command, or the one with the given log id', 'log.undo', [
            new Parameter('id', ParameterType::Integer, 'Id from the command log', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $entry = $this->log->toRedo($arguments->optionalInteger('id'));
        if (!$context->actor->can($entry->permission)) {
            throw AccessDenied::missing($entry->permission);
        }

        $context->changes->apply($entry->changes);
        $this->log->markUndone($entry->id, false);

        return new Outcome(\sprintf('Redone: #%d %s (%s)', $entry->id, $entry->command, $entry->message), targetId: $entry->id);
    }
}
