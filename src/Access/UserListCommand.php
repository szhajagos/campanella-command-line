<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class UserListCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.list', 'user list', 'Lists the users', 'user.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = array_map(static fn(User $user): array => [
            'id' => $user->id,
            'user' => $user->name,
            'type' => $user->aiMode === null ? 'person' : 'AI, ' . $user->aiMode->value,
            'roles' => $user->isFirst() ? '(everything)' : implode(', ', $user->roles),
            'status' => $user->blocked ? 'blocked' : ($user->hasPassword || $user->aiMode !== null ? 'active' : 'no password'),
        ], $this->users->all());

        return new Outcome($rows === [] ? 'There are no users yet. Try: user create <name>' : '', $rows);
    }
}
