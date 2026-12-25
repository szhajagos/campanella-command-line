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

final class BlockRemoveCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('block.remove', 'block remove {id}', 'Removes a block', 'layout.edit', [
            new Parameter('id', ParameterType::Integer, 'Id of the block, see layout show'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $id = $arguments->integer('id');
        if (!$context->changes->exists('block', ['id' => $id])) {
            throw new CommandError(\sprintf('There is no block with the id %d.', $id));
        }
        $context->changes->delete('block', ['id' => $id]);

        return new Outcome(\sprintf('Block %d is removed.', $id));
    }
}
