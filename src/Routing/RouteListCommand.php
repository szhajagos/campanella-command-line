<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class RouteListCommand implements Command
{
    public function __construct(private Routes $routes) {}

    public function definition(): Definition
    {
        return new Definition('route.list', 'route list', 'Lists the addresses of the site', 'route.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = array_map(static fn(Route $route): array => [
            'path' => $route->pattern->path,
            'layout' => $route->layout,
            'template' => $route->template,
            'title' => $route->title,
            'shows' => $route->selection?->describe() ?? '',
        ], $this->routes->all());

        return new Outcome($rows === [] ? 'There are no routes yet. Try: route create / layout=home' : '', $rows);
    }
}
