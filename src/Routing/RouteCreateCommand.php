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

final readonly class RouteCreateCommand implements Command
{
    public function __construct(private RouteOptions $options) {}

    public function definition(): Definition
    {
        return new Definition('route.create', 'route create {path}', 'Creates an address that shows a layout', 'route.edit', [
            new Parameter('path', ParameterType::Text, 'The address, such as /about or /news/{slug}'),
            new Parameter('layout', ParameterType::Name, 'Name of the layout to show'),
            new Parameter('template', ParameterType::Name, 'Name of the template, page by default', required: false),
            new Parameter('title', ParameterType::Text, 'Title of the page', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $pattern = new PathPattern($arguments->text('path'));
        $options = [...['template' => 'page', 'title' => ''], ...$this->options->given($arguments)];
        $context->changes->create('route', ['path' => $pattern->path], ['shape' => $pattern->shape, ...$options]);

        return new Outcome(\sprintf('%s now shows the layout "%s".', $pattern->path, $arguments->text('layout')));
    }
}
