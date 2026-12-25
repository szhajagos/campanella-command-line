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

final readonly class RegionMoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.move-region', 'layout {layout} move-region {region}', 'Moves a region up or down', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('position', ParameterType::Integer, 'The new place, starting from 1'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $layout = $this->layouts->get($arguments->text('layout'));
        $region = $layout->region($arguments->text('region'));
        $position = $arguments->integer('position');
        Siblings::place('region', $region->id, Siblings::without($region->id, array_column($layout->regions, 'id')), $position, $context->changes);

        return new Outcome(\sprintf('The region "%s" is now number %d in the layout "%s".', $region->name, $position, $layout->name));
    }
}
