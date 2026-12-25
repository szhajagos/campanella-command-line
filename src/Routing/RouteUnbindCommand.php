<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class RouteUnbindCommand implements Command
{
    public function __construct(private Routes $routes) {}

    public function definition(): Definition
    {
        return new Definition('route.unbind', 'route unbind {path}', 'Leaves only the layout at an address', 'route.edit', [
            new Parameter('path', ParameterType::Text, 'The address, exactly as in route list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $route = $this->routes->get($arguments->text('path'));
        $context->changes->put('route', ['path' => $route->pattern->path], ['content_query' => null, 'content_limit' => null, 'content_tag' => null]);

        return new Outcome(\sprintf('%s shows only its layout.', $route->pattern->path));
    }
}
