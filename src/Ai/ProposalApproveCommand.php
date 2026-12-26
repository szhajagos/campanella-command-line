<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\Users;
use Campanella\Command\Actor;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Execution;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\Command\Runner;

final readonly class ProposalApproveCommand implements Command
{
    public function __construct(
        private Proposals $proposals,
        private Users $users,
        private Runner $runner,
    ) {}

    public function definition(): Definition
    {
        return new Definition('proposal.approve', 'proposal approve {id}', 'Runs the commands of a proposal; you need their permissions, too', 'proposal.decide', [
            new Parameter('id', ParameterType::Integer, 'Number of the proposal'),
        ]);
    }

    /**
     * Runs in the transaction of this command, so the proposal stays open if one of its commands fails.
     */
    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $proposal = $this->proposals->decide($arguments->integer('id'), Proposal::APPROVED, $context->actor);
        $user = $this->users->get($proposal->user);
        if ($user->blocked) {
            throw new CommandError(\sprintf('"%s" is blocked. Reject the proposal, or unblock the user first: user unblock %1$s', $user->name));
        }
        // Neither of the two can use the other to do more than they may do themselves.
        $executions = $this->runner->run($proposal->commands, $user->actor(Actor::APPROVED)->limitedTo($context->actor));

        return new Outcome(implode("\n", [
            \sprintf('Proposal %d is approved:', $proposal->id),
            ...array_map(static fn(Execution $execution): string => $execution->message(), $executions),
        ]));
    }
}
