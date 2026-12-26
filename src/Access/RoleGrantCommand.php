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

final readonly class RoleGrantCommand implements Command
{
    public function __construct(private Roles $roles, private Permissions $permissions) {}

    public function definition(): Definition
    {
        return new Definition('role.grant', 'role {role} grant {permission}', 'Adds a permission to a role', 'role.manage', [
            new Parameter('role', ParameterType::Name, 'Name of the role'),
            new Parameter('permission', ParameterType::Text, 'Name of the permission, see permission list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $role = $this->roles->get($arguments->text('role'));
        $permission = $this->permissions->check($arguments->text('permission'));
        if (\in_array($permission, $this->roles->permissions($role), true)) {
            return new Outcome(\sprintf('The role "%s" already has the permission "%s".', $role, $permission));
        }
        $context->changes->create(Roles::PERMISSION_TABLE, ['role' => $role, 'permission' => $permission], []);

        return new Outcome(\sprintf('The role "%s" has the permission "%s" now.', $role, $permission));
    }
}
