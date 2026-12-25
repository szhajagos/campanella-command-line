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

final readonly class LayoutRemoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.remove', 'layout remove {name}', 'Removes a layout that has no regions and no routes', 'layout.edit', [
            new Parameter('name', ParameterType::Name, 'Name of the layout'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $layout = $this->layouts->get($arguments->text('name'));
        $context->changes->delete('layout', ['name' => $layout->name]);

        return new Outcome(\sprintf('The layout "%s" is removed.', $layout->name));
    }
}
