<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final class MenuCreateCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('menu.create', 'menu create {menu}', 'Creates an empty menu', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the new menu'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = $arguments->text('menu');
        $context->changes->create(Menus::TABLE, ['name' => $name], []);

        return new Outcome(\sprintf('The menu "%s" is created. To show it: block create region=<name> type=menu menu=%1$s', $name));
    }
}
