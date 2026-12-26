<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\Users;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\OAuth\Grants;

final readonly class AiDisconnectCommand implements Command
{
    public function __construct(private Users $users, private Grants $grants) {}

    public function definition(): Definition
    {
        return new Definition('ai.disconnect', 'ai disconnect {user}', 'Disconnects every app that acts as an AI user', 'ai.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the AI user'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->getAi($arguments->text('user'));
        // Not recorded for undo: nothing should be connected again by one.
        $count = $this->grants->revokeAll($user);

        return new Outcome(\sprintf('%d connection(s) of "%s" ended. A person can connect it again; to prevent that: user block %2$s', $count, $user->name));
    }
}
