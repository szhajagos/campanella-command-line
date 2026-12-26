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

final readonly class UserCreateCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.create', 'user create {user}', 'Creates a user, who can sign in once there is a password', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = $this->users->checkNewName($arguments->text('user'));
        $row = ['name' => $name, 'blocked' => 0, 'created_at' => gmdate('Y-m-d H:i:s')];
        $hint = \sprintf('To set a password, run on the server: bin/campanella user:password %s', $name);

        // Not left to the database, because a dry run uses up a number there.
        if (!$context->changes->exists(Users::TABLE, ['id' => User::FIRST_ID])) {
            $context->changes->create(Users::TABLE, ['id' => User::FIRST_ID], $row);

            return new Outcome(\sprintf('User 1 "%s" exists now. It may do everything and cannot be blocked or removed. %s', $name, $hint));
        }
        $id = $context->changes->createWithId(Users::TABLE, $row);

        return new Outcome(\sprintf('User %d "%s" exists now, without any role. %s', $id, $name, $hint));
    }
}
