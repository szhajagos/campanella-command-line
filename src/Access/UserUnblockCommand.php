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

final readonly class UserUnblockCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.unblock', 'user unblock {user}', 'Lets a blocked user in again', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        $context->changes->put(Users::TABLE, ['id' => $user->id], ['blocked' => 0]);

        return new Outcome(\sprintf($user->blocked === false ? 'The user "%s" is not blocked.' : 'The user "%s" may sign in again.', $user->name));
    }
}
