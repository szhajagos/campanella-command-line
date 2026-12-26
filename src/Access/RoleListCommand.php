<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class RoleListCommand implements Command
{
    public function __construct(private Roles $roles) {}

    public function definition(): Definition
    {
        return new Definition('role.list', 'role list', 'Lists the roles with their permissions', 'user.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = $this->roles->all();

        return new Outcome($rows === [] ? 'There are no roles yet. Try: role create editor' : '', $rows);
    }
}
