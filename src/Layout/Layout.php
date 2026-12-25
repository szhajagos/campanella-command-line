<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\CommandError;

final readonly class Layout
{
    /**
     * @param list<Region> $regions
     */
    public function __construct(
        public string $name,
        public array $regions,
    ) {}

    /**
     * @return list<Block> in the regions and in their columns
     */
    public function blocks(): array
    {
        $blocks = [];
        foreach ($this->regions as $region) {
            $blocks = [...$blocks, ...$region->blocks, ...array_merge(...array_column($region->columns, 'blocks'))];
        }

        return $blocks;
    }

    public function block(int $id): Block
    {
        return array_find($this->blocks(), static fn(Block $block): bool => $block->id === $id)
            ?? throw new CommandError(\sprintf('There is no block with the id %d.', $id));
    }

    /**
     * @return array{Region, Column|null}
     */
    public function placeOf(int $id): array
    {
        foreach ($this->regions as $region) {
            foreach ([null, ...$region->columns] as $column) {
                if (\in_array($id, array_column(($column ?? $region)->blocks, 'id'), true)) {
                    return [$region, $column];
                }
            }
        }

        throw new CommandError(\sprintf('There is no block with the id %d.', $id));
    }

    public function contentBlock(): ?Block
    {
        return array_find($this->blocks(), static fn(Block $block): bool => $block->type === BlockType::Content);
    }

    /**
     * @throws CommandError when the content of an address would have no place
     */
    public function requireContentBlock(): void
    {
        if ($this->contentBlock() === null) {
            throw new CommandError(\sprintf(
                'The layout "%s" has no place for the content. Add one: block create layout=%1$s region=main type=content',
                $this->name,
            ));
        }
    }

    public function region(string $name): Region
    {
        return array_find($this->regions, static fn(Region $region): bool => $region->name === $name)
            ?? throw new CommandError(\sprintf('The layout "%s" has no region named "%s".', $this->name, $name));
    }
}
