<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class UserBlockCommand implements Command
{
    public function __construct(private Users $users, private Sessions $sessions) {}

    public function definition(): Definition
    {
        return new Definition('user.block', 'user block {user}', 'Signs a user out and keeps them out', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        $context->changes->put(Users::TABLE, ['id' => $user->id], ['blocked' => 1]);
        // Not recorded for undo: nobody should be signed in again by one.
        $this->sessions->endAll($user);

        return new Outcome(\sprintf($user->blocked === true ? 'The user "%s" is already blocked.' : 'The user "%s" is blocked.', $user->name));
    }
}
