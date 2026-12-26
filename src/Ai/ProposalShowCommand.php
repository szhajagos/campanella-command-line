<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ProposalShowCommand implements Command
{
    public function __construct(private Proposals $proposals) {}

    public function definition(): Definition
    {
        return new Definition('proposal.show', 'proposal show {id}', 'Shows the commands of a proposal and what became of it', 'proposal.read', [
            new Parameter('id', ParameterType::Integer, 'Number of the proposal'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $proposal = $this->proposals->get($arguments->integer('id'));

        return new Outcome($proposal->commands, [[
            'id' => $proposal->id,
            'user' => $proposal->user,
            'created_utc' => $proposal->createdAt,
            'note' => $proposal->note,
            'dry_run' => $proposal->preview,
            'status' => $proposal->status,
            'decided_by' => $proposal->decidedBy ?? '',
            'decided_utc' => $proposal->decidedAt ?? '',
            'answer' => $proposal->answer,
        ]]);
    }
}
