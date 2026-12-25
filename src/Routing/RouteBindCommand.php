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
use Campanella\Content\Selection;
use Campanella\Content\Tags;
use Campanella\Layout\Layouts;

final readonly class RouteBindCommand implements Command
{
    public function __construct(private Routes $routes, private Layouts $layouts, private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('route.bind', 'route bind {path}', 'Decides what the content block of an address shows', 'route.edit', [
            new Parameter('path', ParameterType::Text, 'The address, exactly as in route list'),
            new Parameter('show', ParameterType::Name, 'article, latest-news or tag'),
            new Parameter('tag', ParameterType::Text, 'With latest-news: only articles with this tag', required: false),
            new Parameter('limit', ParameterType::Integer, 'Length of the list: 1 to 100, 10 by default', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $selection = Selection::fromArguments($arguments, $this->tags);
        $route = $this->routes->get($arguments->text('path'));
        $variable = $selection->query->variable();
        if ($variable !== null && $route->pattern->variables !== [$variable]) {
            throw new CommandError(\sprintf(
                'To show this, the address needs the variable {%s} and no other, such as /example/{%1$s}.',
                $variable,
            ));
        }
        $this->layouts->get($route->layout)->requireContentBlock();
        $context->changes->put('route', ['path' => $route->pattern->path], $selection->columns());

        return new Outcome(\sprintf('%s now shows: %s', $route->pattern->path, $selection->describe()));
    }
}
