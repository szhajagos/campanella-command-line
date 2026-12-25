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

final readonly class BlockCreateCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('block.create', 'block create', 'Puts a block at the end of a region or column', 'layout.edit', [
            new Parameter('region', ParameterType::Name, 'Name of the region'),
            new Parameter('type', ParameterType::Name, 'text or html'),
            new Parameter('content', ParameterType::Text, 'What the block shows'),
            new Parameter('layout', ParameterType::Name, 'Name of the layout; needed if several have such a region', required: false),
            new Parameter('column', ParameterType::Integer, 'Number of the column; without it the block is above the columns', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $type = BlockType::tryFrom($arguments->text('type'));
        if ($type === null) {
            throw new CommandError(\sprintf(
                'There is no block type named "%s". Available: %s.',
                $arguments->text('type'),
                implode(', ', array_column(BlockType::cases(), 'value')),
            ));
        }

        $regionName = $arguments->text('region');
        $layoutName = $arguments->optionalText('layout');
        $layout = $layoutName === null ? $this->layouts->withRegion($regionName) : $this->layouts->get($layoutName);
        $region = $layout->region($regionName);
        $columnNumber = $arguments->optionalInteger('column');
        $place = [
            'region_id' => $region->id,
            'column_id' => $columnNumber === null ? null : $region->column($columnNumber)->id,
        ];

        $id = $context->changes->createWithId('block', [
            ...$place,
            'type' => $type->value,
            'content' => BlockContent::check($arguments->text('content')),
            'position' => $this->layouts->nextPosition('block', $place),
        ]);

        return new Outcome(\sprintf('Block %d is created in the region "%s" of the layout "%s".', $id, $region->name, $layout->name));
    }
}
