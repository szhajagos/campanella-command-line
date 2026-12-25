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

final readonly class ColumnAddCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.add-column', 'layout {layout} region {region} add-column', 'Adds a column after the others', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('width', ParameterType::Integer, 'Width in twelfths of the region, 1 to 12'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $region = $this->layouts->get($arguments->text('layout'))->region($arguments->text('region'));
        $width = ColumnWidth::check($arguments->integer('width'));
        $context->changes->createWithId('layout_column', [
            'region_id' => $region->id,
            'width' => $width,
            'position' => $this->layouts->nextPosition('layout_column', ['region_id' => $region->id]),
        ]);

        return new Outcome(\sprintf('Column %d of the region "%s" is added with width %d.', \count($region->columns) + 1, $region->name, $width));
    }
}
