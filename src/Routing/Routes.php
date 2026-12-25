<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\CommandError;
use Campanella\Content\Selection;
use Doctrine\DBAL\Connection;

/**
 * Reads routes. Changes are made by the commands.
 */
final readonly class Routes
{
    public function __construct(private Connection $connection) {}

    /**
     * @return list<Route> in the order in which they are tried
     */
    public function all(): array
    {
        /** @var list<array{path: string, layout: string, template: string, title: string, content_query: string|null, content_limit: int|null, content_tag: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative('SELECT path, layout, template, title, content_query, content_limit, content_tag FROM route');
        $routes = array_map(
            static fn(array $row): Route => new Route(
                new PathPattern($row['path']),
                $row['layout'],
                $row['template'],
                $row['title'],
                Selection::fromColumns($row['content_query'], $row['content_limit'], $row['content_tag']),
            ),
            $rows,
        );
        usort($routes, static fn(Route $a, Route $b): int => PathPattern::compare($a->pattern, $b->pattern));

        return $routes;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $path): Route
    {
        return array_find($this->all(), static fn(Route $route): bool => $route->pattern->path === $path)
            ?? throw new CommandError(\sprintf('There is no route for %s.', $path));
    }

    public function match(string $address): ?RouteMatch
    {
        foreach ($this->all() as $route) {
            $variables = $route->pattern->match($address);
            if ($variables !== null) {
                return new RouteMatch($route, $variables);
            }
        }

        return null;
    }
}
