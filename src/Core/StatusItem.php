<?php

declare(strict_types=1);

namespace Campanella\Core;

final readonly class StatusItem
{
    public function __construct(
        public string $name,
        public bool $healthy,
        public string $detail,
    ) {}
}
