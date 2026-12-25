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
    ) {}
}
