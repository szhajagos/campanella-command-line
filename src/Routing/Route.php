<?php

declare(strict_types=1);

namespace Campanella\Routing;

final readonly class Route
{
    public function __construct(
        public PathPattern $pattern,
        public string $layout,
        public string $template,
        public string $title,
    ) {}
}
