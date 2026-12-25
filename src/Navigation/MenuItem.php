<?php

declare(strict_types=1);

namespace Campanella\Navigation;

final readonly class MenuItem
{
    public function __construct(
        public int $id,
        public string $label,
        public string $address,
    ) {}
}
