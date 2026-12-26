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

final readonly class BlockSetCommand implements Command
{
    public function __construct(private Layouts $layouts, private BlockOptions $options) {}

    public function definition(): Definition
    {
        return new Definition('block.set', 'block set {id}', 'Changes what a block shows', 'layout.edit', [
            new Parameter('id', ParameterType::Integer, 'Id of the block, see layout show'),
            new Parameter('content', ParameterType::Text, 'What a text or html block shows', required: false),
            new Parameter('show', ParameterType::Name, 'What a list block shows: latest-news', required: false),
            new Parameter('limit', ParameterType::Integer, 'Length of the list: 1 to 100, 10 by default', required: false),
            new Parameter('tag', ParameterType::Text, 'With latest-news: only articles with this tag', required: false),
            new Parameter('menu', ParameterType::Name, 'Name of the menu that a menu block shows', required: false),
            new Parameter('chart', ParameterType::Name, 'Name of the chart that a chart block shows', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $id = $arguments->integer('id');
        $type = $this->layouts->withBlock($id)->block($id)->type;
        if ($type === BlockType::Content) {
            throw new CommandError('A content block shows what the address decides, see: help route.bind');
        }
        $context->changes->put('block', ['id' => $id], $this->options->check($type, $arguments));

        return new Outcome(\sprintf('Block %d is changed.', $id));
    }
}
