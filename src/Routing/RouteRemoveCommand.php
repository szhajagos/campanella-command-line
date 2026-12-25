<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final class RouteRemoveCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('route.remove', 'route remove {path}', 'Removes an address', 'route.edit', [
            new Parameter('path', ParameterType::Text, 'The address, exactly as in route list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $path = $arguments->text('path');
        if (!$context->changes->exists('route', ['path' => $path])) {
            throw new CommandError(\sprintf('There is no route for %s.', $path));
        }
        $context->changes->delete('route', ['path' => $path]);

        return new Outcome(\sprintf('%s is removed.', $path));
    }
}
