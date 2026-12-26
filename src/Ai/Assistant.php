<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\User;
use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Campanella\Command\CommandLog;
use Campanella\Command\Execution;
use Campanella\Command\Invocation;
use Campanella\Command\RedoCommand;
use Campanella\Command\Runner;
use Campanella\Command\UndoCommand;
use Doctrine\DBAL\Connection;

/**
 * Runs the commands of an AI user as its mode allows.
 */
final readonly class Assistant
{
    public function __construct(
        private Connection $connection,
        private Runner $runner,
        private CommandLog $log,
        private Proposals $proposals,
    ) {}

    /**
     * @return list<Execution>
     *
     * @throws CommandError also when a command could change something
     */
    public function read(User $user, string $commands): array
    {
        $changing = self::changing($this->runner->parse($commands));
        if ($changing !== []) {
            throw new CommandError(\sprintf('"%s" can change the site, so it does not belong here. Nothing was run.', $changing[0]->definition->name));
        }

        return $this->runner->run($commands, $user->actor(Actor::MCP));
    }

    /**
     * @return list<Execution>
     *
     * @throws CommandError
     */
    public function preview(User $user, string $commands): array
    {
        return $this->runner->run($commands, $user->actor(Actor::MCP), dryRun: true);
    }

    /**
     * @return list<Execution>|int the number of the proposal if the commands wait for approval
     *
     * @throws CommandError
     */
    public function run(User $user, string $commands, string $note): array|int
    {
        $changing = self::changing($this->runner->parse($commands));
        if ($changing === [] || $user->aiMode === AiMode::Full) {
            return $this->runner->run($commands, $user->actor(Actor::MCP));
        }

        $this->connection->beginTransaction();
        try {
            // One request at a time, so that parallel ones cannot get past the limits together.
            $this->connection->fetchOne('SELECT id FROM user WHERE id = ? FOR UPDATE', [$user->id]);
            $isFree = $user->aiMode === AiMode::Limited
                && $this->log->changesInLastHour($user->id) + \count($changing) <= $user->aiLimit;
            $result = $isFree
                ? $this->runner->run($commands, $user->actor(Actor::MCP))
                : $this->propose($user, $commands, $note, $changing);
            $this->connection->commit();

            return $result;
        } catch (CommandError $error) {
            // The commands are rolled back already. What is left is the log entry about the attempt.
            $this->connection->commit();

            throw $error;
        } catch (\Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        }
    }

    /**
     * @param list<Invocation> $changing
     */
    private function propose(User $user, string $commands, string $note, array $changing): int
    {
        foreach ($changing as $invocation) {
            $isRelative = $invocation->command instanceof UndoCommand || $invocation->command instanceof RedoCommand;
            if ($isRelative && $invocation->arguments->optionalInteger('id') === null) {
                throw new CommandError('Give the id from the log, because other commands may run before this one is approved.');
            }
        }
        $preview = implode("\n", array_map(static fn(Execution $execution): string => $execution->message(), $this->preview($user, $commands)));

        return $this->proposals->add($user, Runner::clean($commands), $note, $preview);
    }

    /**
     * @param list<Invocation> $invocations
     *
     * @return list<Invocation>
     */
    private static function changing(array $invocations): array
    {
        return array_values(array_filter($invocations, static fn(Invocation $invocation): bool => !$invocation->definition->readOnly));
    }
}
