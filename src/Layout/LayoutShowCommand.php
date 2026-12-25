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

final readonly class LayoutShowCommand implements Command
{
    private const int EXCERPT_LENGTH = 60;

    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.show', 'layout show {name}', 'Shows the regions, columns and blocks of a layout', 'layout.read', [
            new Parameter('name', ParameterType::Name, 'Name of the layout'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $layout = $this->layouts->get($arguments->text('name'));
        $rows = [];
        foreach ($layout->regions as $region) {
            $rows = [...$rows, ...self::rows($region->name, '', $region->blocks, $region->columns === [])];
            foreach ($region->columns as $column) {
                $label = \sprintf('%d (width %d)', $column->number, $column->width);
                $rows = [...$rows, ...self::rows($region->name, $label, $column->blocks, true)];
            }
        }

        return new Outcome($rows === [] ? \sprintf('The layout "%s" has no regions yet.', $layout->name) : '', $rows);
    }

    /**
     * @param list<Block> $blocks
     *
     * @return list<array{region: string, column: string, block: string, type: string, content: string}>
     */
    private static function rows(string $region, string $column, array $blocks, bool $showIfEmpty): array
    {
        $place = ['region' => $region, 'column' => $column];
        if ($blocks === []) {
            return $showIfEmpty ? [[...$place, 'block' => '', 'type' => '', 'content' => '']] : [];
        }

        return array_map(static fn(Block $block): array => [
            ...$place,
            'block' => (string) $block->id,
            'type' => $block->type->value,
            'content' => mb_strimwidth((string) preg_replace('/\s+/u', ' ', $block->selection?->describe() ?? $block->content), 0, self::EXCERPT_LENGTH, '…'),
        ], $blocks);
    }
}
