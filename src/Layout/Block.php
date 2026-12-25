<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Content\Selection;

final readonly class Block
{
    public function __construct(
        public int $id,
        public BlockType $type,
        public string $content,
        public ?Selection $selection = null,
        public ?string $menu = null,
    ) {}

    /**
     * What the block shows, for lists of blocks.
     */
    public function describe(): string
    {
        return $this->selection?->describe() ?? $this->menu ?? $this->content;
    }
}
