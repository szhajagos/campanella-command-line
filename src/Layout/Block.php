<?php

declare(strict_types=1);

namespace Campanella\Layout;

final readonly class Block
{
    public function __construct(
        public int $id,
        public BlockType $type,
        public string $content,
    ) {}
}
