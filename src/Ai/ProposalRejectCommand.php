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

final readonly class ProposalRejectCommand implements Command
{
    public function __construct(private Proposals $proposals) {}

    public function definition(): Definition
    {
        return new Definition('proposal.reject', 'proposal reject {id}', 'Closes a proposal without running it', 'proposal.decide', [
            new Parameter('id', ParameterType::Integer, 'Number of the proposal'),
            new Parameter('reason', ParameterType::Text, 'What the AI user should know', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $proposal = $this->proposals->decide(
            $arguments->integer('id'),
            Proposal::REJECTED,
            $context->actor,
            $arguments->optionalText('reason') ?? '',
        );

        return new Outcome(\sprintf('Proposal %d is rejected.', $proposal->id));
    }
}
