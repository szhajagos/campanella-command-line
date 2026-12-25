<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class UndoCommand implements Command
{
    public function __construct(private CommandLog $log) {}

    public function definition(): Definition
    {
        return new Definition('undo', 'undo {id}', 'Reverses the last command, or the one with the given log id', 'log.undo', [
            new Parameter('id', ParameterType::Integer, 'Id from the command log', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $entries = $this->log->toUndo($arguments->optionalInteger('id'));
        foreach ($entries as $entry) {
            if (!$context->actor->can($entry->permission)) {
                throw AccessDenied::missing($entry->permission);
            }
        }
        foreach ($entries as $entry) {
            $context->changes->apply(array_map(
                static fn(Change $change): Change => $change->inverse(),
                array_reverse($entry->changes),
            ));
            $this->log->markUndone($entry->id, true);
        }

        return new Outcome(LogEntry::describe('Undone', $entries), targetId: $entries[0]->id);
    }
}
