<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class LogCommand implements Command
{
    private const int MAXIMUM = 200;

    public function __construct(private CommandLog $log) {}

    public function definition(): Definition
    {
        return new Definition('log', 'log', 'Lists the latest commands, newest first', 'log.read', [
            new Parameter('limit', ParameterType::Integer, 'How many to list: 1 to 200, 20 by default', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $limit = $arguments->optionalInteger('limit') ?? 20;
        if ($limit < 1 || $limit > self::MAXIMUM) {
            throw new CommandError(\sprintf('The limit must be between 1 and %d.', self::MAXIMUM));
        }
        $rows = $this->log->latest($limit);

        return new Outcome($rows === [] ? 'The command log is empty.' : '', $rows);
    }
}
