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

final readonly class RoleRevokeCommand implements Command
{
    public function __construct(private Roles $roles) {}

    public function definition(): Definition
    {
        return new Definition('role.revoke', 'role {role} revoke {permission}', 'Takes a permission from a role', 'role.manage', [
            new Parameter('role', ParameterType::Name, 'Name of the role'),
            new Parameter('permission', ParameterType::Text, 'Name of the permission, see permission list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $role = $this->roles->get($arguments->text('role'));
        $permission = $arguments->text('permission');
        if (!\in_array($permission, $this->roles->permissions($role), true)) {
            throw new CommandError(\sprintf('The role "%s" does not have the permission "%s".', $role, $permission));
        }
        $context->changes->delete(Roles::PERMISSION_TABLE, ['role' => $role, 'permission' => $permission]);

        return new Outcome(\sprintf('The role "%s" no longer has the permission "%s".', $role, $permission));
    }
}
