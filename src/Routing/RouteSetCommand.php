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

final readonly class RouteSetCommand implements Command
{
    public function __construct(private RouteOptions $options) {}

    public function definition(): Definition
    {
        return new Definition('route.set', 'route set {path}', 'Changes the layout, template or title of an address', 'route.edit', [
            new Parameter('path', ParameterType::Text, 'The address, exactly as in route list'),
            new Parameter('layout', ParameterType::Name, 'Name of the layout to show', required: false),
            new Parameter('template', ParameterType::Name, 'Name of the template', required: false),
            new Parameter('title', ParameterType::Text, 'Title of the page', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $path = $arguments->text('path');
        if (!$context->changes->exists('route', ['path' => $path])) {
            throw new CommandError(\sprintf('There is no route for %s.', $path));
        }
        $options = $this->options->given($arguments);
        if ($options === []) {
            throw new CommandError('Give at least one of layout, template and title.');
        }
        $context->changes->put('route', ['path' => $path], $options);

        return new Outcome(\sprintf('%s is changed.', $path));
    }
}
