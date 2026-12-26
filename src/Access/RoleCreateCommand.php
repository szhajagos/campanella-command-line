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

final readonly class RoleCreateCommand implements Command
{
    public function __construct(private Roles $roles) {}

    public function definition(): Definition
    {
        return new Definition('role.create', 'role create {role}', 'Creates a role without permissions', 'role.manage', [
            new Parameter('role', ParameterType::Name, 'Name of the role'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $role = $arguments->text('role');
        if ($this->roles->exists($role)) {
            throw new CommandError(\sprintf('There is already a role named "%s".', $role));
        }
        $context->changes->create(Roles::TABLE, ['name' => $role], []);

        return new Outcome(\sprintf('The role "%s" exists now. Give it permissions: role %1$s grant <permission>', $role));
    }
}
