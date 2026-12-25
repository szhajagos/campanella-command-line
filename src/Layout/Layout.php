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

    public function region(string $name): Region
    {
        return array_find($this->regions, static fn(Region $region): bool => $region->name === $name)
            ?? throw new CommandError(\sprintf('The layout "%s" has no region named "%s".', $this->name, $name));
    }
}
