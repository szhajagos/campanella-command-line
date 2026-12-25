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

final readonly class ColumnSetCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.set-column', 'layout {layout} region {region} set-column {column}', 'Changes the width of a column', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('column', ParameterType::Integer, 'Number of the column, starting from 1'),
            new Parameter('width', ParameterType::Integer, 'Width in twelfths of the region, 1 to 12'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $region = $this->layouts->get($arguments->text('layout'))->region($arguments->text('region'));
        $column = $region->column($arguments->integer('column'));
        $width = ColumnWidth::check($arguments->integer('width'));
        $context->changes->put('layout_column', ['id' => $column->id], ['width' => $width]);

        return new Outcome(\sprintf('Column %d of the region "%s" now has width %d.', $column->number, $region->name, $width));
    }
}
