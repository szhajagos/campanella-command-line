<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class PermissionListCommand implements Command
{
    public function __construct(private Permissions $permissions) {}

    public function definition(): Definition
    {
        return new Definition('permission.list', 'permission list', 'Lists the permissions with the commands that need them', 'user.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = [['permission' => Permissions::ALL, 'commands' => 'every command, including those of later versions']];
        foreach ($this->permissions->all() as $permission => $commands) {
            $rows[] = ['permission' => $permission, 'commands' => implode(', ', $commands)];
        }

        return new Outcome('', $rows);
    }
}
