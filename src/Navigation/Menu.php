<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\CommandError;

final readonly class Menu
{
    /**
     * @param list<MenuItem> $items
     */
    public function __construct(
        public string $name,
        public array $items,
    ) {}

    /**
     * @param int $number place in the menu, starting from 1
     */
    public function item(int $number): MenuItem
    {
        return $this->items[$number - 1] ?? throw new CommandError(\sprintf(
            'The menu "%s" has no item %d. It has %d item(s).',
            $this->name,
            $number,
            \count($this->items),
        ));
    }
}
