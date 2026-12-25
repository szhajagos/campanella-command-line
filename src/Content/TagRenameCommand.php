<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class TagRenameCommand implements Command
{
    public function __construct(private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('tag.rename', 'tag rename {slug} {name}', 'Changes what visitors read; the address stays', 'tag.manage', [
            new Parameter('slug', ParameterType::Text, 'The tag, see tag list'),
            new Parameter('name', ParameterType::Text, 'The new name'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $tag = $this->tags->get($arguments->text('slug'));
        $name = Tags::checkName($arguments->text('name'));
        $context->changes->put(Tags::TABLE, ['slug' => $tag->slug], ['name' => $name]);

        return new Outcome(\sprintf('The tag "%s" now reads "%s".', $tag->slug, $name));
    }
}
