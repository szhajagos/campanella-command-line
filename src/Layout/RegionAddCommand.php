<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class RegionAddCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.add-region', 'layout {layout} add-region {region}', 'Adds a region below the others', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the new region, such as main'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $layout = $this->layouts->get($arguments->text('layout'));
        $region = $arguments->text('region');
        if (\in_array($region, array_column($layout->regions, 'name'), true)) {
            throw new CommandError(\sprintf('The layout "%s" already has a region named "%s".', $layout->name, $region));
        }

        $context->changes->createWithId('region', [
            'layout' => $layout->name,
            'name' => $region,
            'position' => $this->layouts->nextPosition('region', ['layout' => $layout->name]),
        ]);

        return new Outcome(\sprintf('The region "%s" is added to the layout "%s".', $region, $layout->name));
    }
}
