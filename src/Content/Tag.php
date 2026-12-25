<?php

declare(strict_types=1);

namespace Campanella\Content;

final readonly class Tag
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {}
}
