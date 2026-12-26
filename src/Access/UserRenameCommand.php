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

final readonly class UserRenameCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('user.rename', 'user rename {user} {new-name}', 'Changes the name of a user', 'user.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the user'),
            new Parameter('new-name', ParameterType::Name, 'The new name'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->get($arguments->text('user'));
        $name = $this->users->checkNewName($arguments->text('new-name'));
        $context->changes->put(Users::TABLE, ['id' => $user->id], ['name' => $name]);

        return new Outcome(\sprintf('The user "%s" is now "%s".', $user->name, $name));
    }
}
