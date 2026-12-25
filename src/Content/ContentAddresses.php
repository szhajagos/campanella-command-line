<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Routing\PathPattern;
use Campanella\Routing\Route;
use Campanella\Routing\Routes;

/**
 * Finds the addresses of articles and tags: those of the first route bound to them.
 */
final readonly class ContentAddresses
{
    public function __construct(private Routes $routes) {}

    public function pattern(ContentQuery $query): ?PathPattern
    {
        return array_find(
            $this->routes->all(),
            static fn(Route $route): bool => $route->selection?->query === $query,
        )?->pattern;
    }
}
