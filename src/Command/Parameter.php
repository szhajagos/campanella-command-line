<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class Parameter
{
    public function __construct(
        public string $name,
        public ParameterType $type,
        public string $description,
        public bool $required = true,
    ) {}
}
