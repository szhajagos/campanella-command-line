<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class SourceRemoveCommand implements Command
{
    public function __construct(private Sources $sources) {}

    public function definition(): Definition
    {
        return new Definition('source.remove', 'source remove {name}', 'Removes a news source; its news stays until it expires', 'source.manage', [
            new Parameter('name', ParameterType::Name, 'Name of the source, see source list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $source = $this->sources->getLocked($arguments->text('name'), $context->changes);
        $context->changes->delete(Sources::TABLE, ['name' => $source->name]);

        return new Outcome(\sprintf('The source "%s" is removed, together with its key if it had one. Undo does not bring the key back.', $source->name));
    }
}
