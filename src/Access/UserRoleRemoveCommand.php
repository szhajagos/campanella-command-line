<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class UserRoleRemoveCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.remove-role', 'user {user} remove-role {role}', 'Takes a role from a user', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
            new Parameter('role', ParameterType::Name, 'Name of the role'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        $role = $arguments->text('role');
        if (!\in_array($role, $user->roles, true)) {
            throw new CommandError(\sprintf('The user "%s" does not have the role "%s".', $user->name, $role));
        }
        $context->changes->delete(Users::ROLE_TABLE, ['user_id' => $user->id, 'role' => $role]);

        return new Outcome(\sprintf('The user "%s" no longer has the role "%s".', $user->name, $role));
    }
}
