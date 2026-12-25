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

final readonly class ColumnRemoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.remove-column', 'layout {layout} region {region} remove-column {column}', 'Removes a column that has no blocks', 'layout.edit', [
            new Parameter('layout', ParameterType::Name, 'Name of the layout'),
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('column', ParameterType::Integer, 'Number of the column, starting from 1'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $region = $this->layouts->get($arguments->text('layout'))->region($arguments->text('region'));
        $column = $region->column($arguments->integer('column'));
        $context->changes->delete('layout_column', ['id' => $column->id]);

        return new Outcome(\sprintf('Column %d of the region "%s" is removed.', $column->number, $region->name));
    }
}
