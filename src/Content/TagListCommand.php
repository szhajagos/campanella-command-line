<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class TagListCommand implements Command
{
    public function __construct(private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('tag.list', 'tag list', 'Lists the tags', 'content.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = $this->tags->all();

        return new Outcome($rows === [] ? 'There are no tags yet. Try: tag create Weather' : '', $rows);
    }
}
