<?php

declare(strict_types=1);

namespace Campanella\Layout;

final readonly class Column
{
    /**
     * @param int         $number place in the region, starting from 1
     * @param int         $width  in twelfths of the region
     * @param list<Block> $blocks
     */
    public function __construct(
        public int $id,
        public int $number,
        public int $width,
        public array $blocks,
    ) {}
}
