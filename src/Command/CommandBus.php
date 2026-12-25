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
    ) {}

    /**
     * @param bool $dryRun run the command for real, then roll everything back
     *
     * @throws CommandError
     */
    public function dispatch(Invocation $invocation, Actor $actor, bool $dryRun = false): Execution
    {
        try {
            if (!$actor->can($invocation->definition->permission)) {
                throw AccessDenied::missing($invocation->definition->permission);
            }

            return $this->execute($invocation, $actor, $dryRun);
        } catch (CommandError $error) {
            // Refused attempts belong to the audit trail, too.
            if ($error instanceof AccessDenied || (!$dryRun && !$invocation->definition->readOnly)) {
                $this->log->add($invocation, $actor, $error instanceof AccessDenied ? 'denied' : 'failed', $error->getMessage());
            }

            throw $error;
        }
    }

    private function execute(Invocation $invocation, Actor $actor, bool $dryRun): Execution
    {
        $recorder = new ChangeRecorder($this->connection);
        $logId = null;

        $this->connection->beginTransaction();
        try {
            $outcome = $invocation->command->execute($invocation->arguments, new Context($actor, $recorder));

            if ($invocation->definition->readOnly) {
                if ($recorder->changes !== []) {
                    throw new \LogicException(\sprintf('The read-only command "%s" changed data.', $invocation->definition->name));
                }
            } elseif (!$dryRun) {
                $logId = $this->log->add($invocation, $actor, 'succeeded', $outcome->message, $recorder->changes, $outcome->targetId);
            }

            if ($dryRun) {
                $this->connection->rollBack();
            } else {
                $this->connection->commit();
            }
        } catch (\Throwable $exception) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }

        return new Execution($outcome, $recorder->changes, $dryRun, $logId);
    }
}
