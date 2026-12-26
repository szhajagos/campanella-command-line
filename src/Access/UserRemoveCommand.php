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

final readonly class UserRemoveCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.remove', 'user remove {user}', 'Removes a user together with their password', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        foreach ($user->roles as $role) {
            $context->changes->delete(Users::ROLE_TABLE, ['user_id' => $user->id, 'role' => $role]);
        }
        $context->changes->delete(Users::TABLE, ['id' => $user->id]);

        return new Outcome(\sprintf($user->aiMode === null
            ? 'The user "%s" is removed. After an undo they need a new password.'
            : 'The AI user "%s" is removed. After an undo it has to be connected again.', $user->name));
    }
}
