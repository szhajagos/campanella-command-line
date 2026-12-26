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

final readonly class UserRoleAddCommand implements Command
{
    public function __construct(private Users $users, private Roles $roles) {}

    public function definition(): Definition
    {
        return new Definition('user.add-role', 'user {user} add-role {role}', 'Gives a role to a user', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
            new Parameter('role', ParameterType::Name, 'Name of the role'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        $role = $this->roles->get($arguments->text('role'));
        if (\in_array($role, $user->roles, true)) {
            return new Outcome(\sprintf('The user "%s" already has the role "%s".', $user->name, $role));
        }
        $context->changes->create(Users::ROLE_TABLE, ['user_id' => $user->id, 'role' => $role], []);

        return new Outcome(\sprintf('The user "%s" has the role "%s" now.', $user->name, $role));
    }
}
