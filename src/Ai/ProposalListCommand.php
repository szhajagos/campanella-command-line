<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ProposalListCommand implements Command
{
    private const int MAXIMUM = 200;

    public function __construct(private Proposals $proposals) {}

    public function definition(): Definition
    {
        return new Definition('proposal.list', 'proposal list', 'Lists the latest proposals of the AI users, newest first', 'proposal.read', [
            new Parameter('limit', ParameterType::Integer, 'How many to list: 1 to 200, 20 by default', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $limit = $arguments->optionalInteger('limit') ?? 20;
        if ($limit < 1 || $limit > self::MAXIMUM) {
            throw new CommandError(\sprintf('The limit must be between 1 and %d.', self::MAXIMUM));
        }
        $rows = array_map(static fn(Proposal $proposal): array => [
            'id' => $proposal->id,
            'user' => $proposal->user,
            'created_utc' => $proposal->createdAt,
            'status' => $proposal->status,
            'decided_by' => $proposal->decidedBy ?? '',
            'answer' => $proposal->answer,
            'commands' => mb_strimwidth($proposal->commands, 0, 200, '…'),
        ], $this->proposals->latest($limit));

        return new Outcome($rows === [] ? 'There are no proposals.' : '', $rows);
    }
}
