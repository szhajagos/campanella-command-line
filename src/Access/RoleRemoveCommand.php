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

final readonly class RoleRemoveCommand implements Command
{
    public function __construct(private Roles $roles) {}

    public function definition(): Definition
    {
        return new Definition('role.remove', 'role remove {role}', 'Removes a role that no user has', 'role.manage', [
            new Parameter('role', ParameterType::Name, 'Name of the role'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $role = $this->roles->get($arguments->text('role'));
        $users = $this->roles->usersWith($role);
        if ($users !== []) {
            throw new CommandError(\sprintf('The role "%s" belongs to these users: %s. Take it from them first.', $role, implode(', ', $users)));
        }
        foreach ($this->roles->permissions($role) as $permission) {
            $context->changes->delete(Roles::PERMISSION_TABLE, ['role' => $role, 'permission' => $permission]);
        }
        $context->changes->delete(Roles::TABLE, ['name' => $role]);

        return new Outcome(\sprintf('The role "%s" is removed.', $role));
    }
}
