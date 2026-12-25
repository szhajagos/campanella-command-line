<?php

declare(strict_types=1);

namespace Campanella\Routing;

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
        /** @var list<array{path: string, layout: string, template: string, title: string}> $rows */
        $rows = $this->connection->fetchAllAssociative('SELECT path, layout, template, title FROM route');
        $routes = array_map(
            static fn(array $row): Route => new Route(new PathPattern($row['path']), $row['layout'], $row['template'], $row['title']),
            $rows,
        );
        usort($routes, static fn(Route $a, Route $b): int => PathPattern::compare($a->pattern, $b->pattern));

        return $routes;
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
