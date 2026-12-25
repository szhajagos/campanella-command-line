<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Routing\Route;
use Campanella\Routing\Routes;

/**
 * Finds the address of an article: the first route bound to articles.
 */
final readonly class ArticleAddress
{
    public function __construct(private Routes $routes) {}

    public function of(string $slug): ?string
    {
        return $this->route()?->pattern->fill(['slug' => $slug]);
    }

    public function route(): ?Route
    {
        return array_find(
            $this->routes->all(),
            static fn(Route $route): bool => $route->selection?->query === ContentQuery::Article,
        );
    }
}
