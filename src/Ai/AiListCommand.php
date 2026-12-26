<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\User;
use Campanella\Access\Users;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandLog;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\OAuth\Grants;

final readonly class AiListCommand implements Command
{
    public function __construct(
        private Users $users,
        private CommandLog $log,
        private Grants $grants,
    ) {}

    public function definition(): Definition
    {
        return new Definition('ai.list', 'ai list', 'Lists the AI users with their modes and connected apps', 'user.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = array_map(fn(User $user): array => [
            'user' => $user->name,
            'mode' => $user->aiMode->value ?? '',
            'limit_per_hour' => $user->aiLimit,
            'changes_last_hour' => $this->log->changesInLastHour($user->id),
            'status' => $user->blocked ? 'blocked' : 'active',
            'roles' => implode(', ', $user->roles),
            'connections' => implode("\n", $this->grants->describe($user)),
        ], $this->users->ai());

        return new Outcome($rows === [] ? 'There are no AI users yet. Try: ai create claude' : '', $rows);
    }
}
