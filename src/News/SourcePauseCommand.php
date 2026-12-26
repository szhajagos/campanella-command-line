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

final readonly class SourcePauseCommand implements Command
{
    public function __construct(private Sources $sources) {}

    public function definition(): Definition
    {
        return new Definition('source.pause', 'source pause {name}', 'Takes no news from a source until it is resumed', 'source.manage', [
            new Parameter('name', ParameterType::Name, 'Name of the source, see source list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $source = $this->sources->getLocked($arguments->text('name'), $context->changes);
        $context->changes->put(Sources::TABLE, ['name' => $source->name], ['paused' => 1]);

        return new Outcome(\sprintf('The source "%s" is paused. To go on: source resume %1$s', $source->name));
    }
}
