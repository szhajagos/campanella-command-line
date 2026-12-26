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

    /**
     * An address that shows only this tag wins over one for all tags.
     *
     * @param list<string> $slugs
     *
     * @return array<string, string> address by tag, without the tags that have none
     */
    public function ofTags(array $slugs): array
    {
        $addresses = [];
        $routes = $this->routes->all();
        foreach (array_unique($slugs) as $slug) {
            $route = array_find($routes, static fn(Route $route): bool => $route->selection?->tag === $slug && $route->pattern->variables === [])
                ?? array_find($routes, static fn(Route $route): bool => $route->selection?->query === ContentQuery::Tag);
            if ($route !== null) {
                $addresses[$slug] = $route->pattern->fill(['tag' => $slug]);
            }
        }

        return $addresses;
    }
}
