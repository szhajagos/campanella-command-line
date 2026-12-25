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

final readonly class BlockMoveCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('block.move', 'block move {id}', 'Moves a block to another place in its layout', 'layout.edit', [
            new Parameter('id', ParameterType::Integer, 'Id of the block, see layout show'),
            new Parameter('region', ParameterType::Name, 'Name of the new region; without it the block stays in its region', required: false),
            new Parameter('column', ParameterType::Integer, 'Number of the new column', required: false),
            new Parameter('position', ParameterType::Integer, 'The new place, starting from 1; the end by default', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $id = $arguments->integer('id');
        $layout = $this->layouts->withBlock($id);
        $regionName = $arguments->optionalText('region');
        $columnNumber = $arguments->optionalInteger('column');
        $position = $arguments->optionalInteger('position');
        if ($regionName === null && $columnNumber === null && $position === null) {
            throw new CommandError('Give at least one of region, column and position.');
        }

        [$region, $column] = $layout->placeOf($id);
        if ($regionName !== null) {
            $region = $layout->region($regionName);
            $column = null;
        }
        if ($columnNumber !== null) {
            $column = $region->column($columnNumber);
        }

        $context->changes->put('block', ['id' => $id], ['region_id' => $region->id, 'column_id' => $column?->id]);
        Siblings::place('block', $id, Siblings::without($id, array_column(($column ?? $region)->blocks, 'id')), $position, $context->changes);

        return new Outcome(\sprintf(
            'Block %d is moved to %s the region "%s".',
            $id,
            $column === null ? 'the full width of' : \sprintf('column %d of', $column->number),
            $region->name,
        ));
    }
}
