<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final class LayoutCreateCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('layout.create', 'layout create {name}', 'Creates an empty layout', 'layout.edit', [
            new Parameter('name', ParameterType::Name, 'Name of the new layout'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = $arguments->text('name');
        $context->changes->create('layout', ['name' => $name], []);

        return new Outcome(\sprintf('The layout "%s" is created.', $name));
    }
}
