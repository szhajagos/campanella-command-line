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

final readonly class RegionRemoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.remove-region', 'layout {layout} remove-region {region}', 'Removes a region that has no columns and no blocks', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $layout = $this->layouts->get($arguments->text('layout'));
        $region = $layout->region($arguments->text('region'));
        $context->changes->delete('region', ['id' => $region->id]);

        return new Outcome(\sprintf('The region "%s" is removed from the layout "%s".', $region->name, $layout->name));
    }
}
