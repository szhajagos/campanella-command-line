<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\CommandError;

final readonly class Region
{
    /**
     * @param list<Block>  $blocks  blocks outside the columns, shown above them at full width
     * @param list<Column> $columns
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $blocks,
        public array $columns,
    ) {}

    public function column(int $number): Column
    {
        return $this->columns[$number - 1] ?? throw new CommandError(\sprintf(
            'The region "%s" has no column %d. It has %d column(s).',
            $this->name,
            $number,
            \count($this->columns),
        ));
    }
}
