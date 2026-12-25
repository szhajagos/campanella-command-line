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

final readonly class ColumnMoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.move-column', 'layout {layout} region {region} move-column {column}', 'Moves a column with its blocks', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('column', ParameterType::Integer, 'Number of the column, starting from 1'),
            new Parameter('position', ParameterType::Integer, 'The new place, starting from 1'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $region = $this->layouts->get($arguments->text('layout'))->region($arguments->text('region'));
        $column = $region->column($arguments->integer('column'));
        $position = $arguments->integer('position');
        Siblings::place('layout_column', $column->id, Siblings::without($column->id, array_column($region->columns, 'id')), $position, $context->changes);

        return new Outcome(\sprintf('Column %d of the region "%s" is now column %d.', $column->number, $region->name, $position));
    }
}
