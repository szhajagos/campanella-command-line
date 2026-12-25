<?php

declare(strict_types=1);

namespace Campanella\Routing;

final readonly class RouteMatch
{
    /**
     * @param array<string, string> $variables
     */
    public function __construct(
        public Route $route,
        public array $variables,
    ) {}
}
