<?php

declare(strict_types=1);

namespace Campanella\Command;

use Doctrine\DBAL\Connection;

/**
 * The only way to change the system: checks the permission, runs the command
 * in a transaction and writes the command log.
 */
final readonly class CommandBus
{
    public function __construct(
        private Connection $connection,
        private CommandLog $log,
        private ChangeGuard $guard,
    ) {}

    /**
     * @param bool $dryRun run the command for real, then roll everything back
     *
     * @throws CommandError
     */
    public function dispatch(Invocation $invocation, Actor $actor, bool $dryRun = false): Execution
    {
        return $this->inTransaction($dryRun, fn(): Execution => $this->execute($invocation, $actor, $dryRun));
    }

    /**
     * Runs all commands of a script, or none if one of them fails.
     *
     * @param list<ScriptStep> $steps
     *
     * @return list<Execution>
     *
     * @throws CommandError
     */
    public function dispatchScript(array $steps, Actor $actor, bool $dryRun = false): array
    {
        return $this->inTransaction($dryRun, function () use ($steps, $actor, $dryRun): array {
            $executions = [];
            foreach ($steps as $step) {
                try {
                    $executions[] = $this->execute($step->invocation, $actor, $dryRun);
                } catch (CommandFailed $failed) {
                    throw new CommandFailed($failed->invocation, $failed->actor, $failed->reason, $step->line);
                }
            }
            $this->log->joinScript(array_values(array_filter(array_column($executions, 'logId'))));

            return $executions;
        });
    }

    /**
     * @template T
     *
     * @param \Closure(): T $run
     *
     * @return T
     */
    private function inTransaction(bool $dryRun, \Closure $run): mixed
    {
        $this->connection->beginTransaction();
        try {
            $result = $run();
            if ($dryRun) {
                $this->connection->rollBack();
            } else {
                $this->connection->commit();
            }

            return $result;
        } catch (\Throwable $exception) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            if (!$exception instanceof CommandFailed) {
                throw $exception;
            }

            // Refused attempts belong to the audit trail, too. Written after the rollback, which would remove it.
            $denied = $exception->reason instanceof AccessDenied;
            if ($denied || (!$dryRun && !$exception->invocation->definition->readOnly)) {
                $this->log->add($exception->invocation, $exception->actor, $denied ? 'denied' : 'failed', $exception->reason->getMessage());
            }

            throw $exception->forUser();
        }
    }

    /**
     * @throws CommandFailed
     */
    private function execute(Invocation $invocation, Actor $actor, bool $dryRun): Execution
    {
        $definition = $invocation->definition;
        $recorder = new ChangeRecorder($this->connection);
        try {
            if (!$actor->can($definition->permission)) {
                throw AccessDenied::missing($definition->permission);
            }
            $outcome = $invocation->command->execute($invocation->arguments, new Context($actor, $recorder));
            $this->guard->check($actor, $recorder->changes);
        } catch (CommandError $error) {
            throw new CommandFailed($invocation, $actor, $error);
        }

        $logId = null;
        if ($definition->readOnly) {
            if ($recorder->changes !== []) {
                throw new \LogicException(\sprintf('The read-only command "%s" changed data.', $definition->name));
            }
        } elseif (!$dryRun) {
            $logId = $this->log->add($invocation, $actor, 'succeeded', $outcome->message, $recorder->changes, $outcome->targetId);
        }

        return new Execution($outcome, $recorder->changes, $dryRun, $logId);
    }
}
