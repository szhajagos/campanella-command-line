<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Actor;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class UserShowCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.show', 'user show {user}', 'Shows the roles and permissions of a user', 'user.read', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));

        return new Outcome(\sprintf(
            "User %d: %s\nCreated: %s UTC\nStatus: %s\n%s\nRoles: %s\nPermissions: %s",
            $user->id,
            $user->name,
            $user->createdAt,
            $user->blocked ? 'blocked' : 'active',
            $user->aiMode === null
                ? 'Password: ' . ($user->hasPassword ? 'set' : 'not set, so signing in is not possible')
                : \sprintf('AI user, mode: %s. Whatever its roles say, it never gets: %s', $user->aiMode->value, implode(', ', Actor::NEVER_FOR_AI)),
            implode(', ', $user->roles) ?: 'none',
            $user->permissions === null ? 'everything' : (implode(', ', $user->permissions) ?: 'none'),
        ));
    }
}
