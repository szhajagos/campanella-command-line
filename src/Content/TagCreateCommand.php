<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class TagCreateCommand implements Command
{
    public function __construct(private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('tag.create', 'tag create {name}', 'Creates a tag', 'tag.manage', [
            new Parameter('name', ParameterType::Text, 'What visitors read, such as "Local politics"'),
            new Parameter('slug', ParameterType::Text, 'Its form in addresses and commands; made from the name if missing', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = Tags::checkName($arguments->text('name'));
        $slug = $arguments->optionalText('slug');
        $slug = $slug === null ? Slug::fromText($name) : Slug::check($slug);
        if ($this->tags->find($slug) !== null) {
            throw new CommandError(\sprintf('There is already a tag "%s".', $slug));
        }
        $context->changes->create(Tags::TABLE, ['slug' => $slug], ['name' => $name]);

        return new Outcome(\sprintf('The tag "%s" is created. To use it: article tag <article> %1$s', $slug));
    }
}
