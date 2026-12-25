<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\Routing\Route;
use Campanella\Routing\Routes;

final readonly class BlockRemoveCommand implements Command
{
    public function __construct(private Layouts $layouts, private Routes $routes) {}

    public function definition(): Definition
    {
        return new Definition('block.remove', 'block remove {id}', 'Removes a block', 'layout.edit', [
            new Parameter('id', ParameterType::Integer, 'Id of the block, see layout show'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $id = $arguments->integer('id');
        $layout = $this->layouts->withBlock($id);
        if ($layout->block($id)->type === BlockType::Content) {
            $user = array_find(
                $this->routes->all(),
                static fn(Route $route): bool => $route->layout === $layout->name && $route->selection !== null,
            );
            if ($user !== null) {
                throw new CommandError(\sprintf('%s needs this block for its content. First: route unbind %1$s', $user->pattern->path));
            }
        }
        $context->changes->delete('block', ['id' => $id]);

        return new Outcome(\sprintf('Block %d is removed.', $id));
    }
}
