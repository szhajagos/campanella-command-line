<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class SourceSetCommand implements Command
{
    public function __construct(private Sources $sources) {}

    public function definition(): Definition
    {
        return new Definition('source.set', 'source set {name}', 'Changes a news source', 'source.manage', [
            new Parameter('name', ParameterType::Name, 'Name of the source, see source list'),
            new Parameter('title', ParameterType::Text, 'Name that readers see below an article', required: false),
            new Parameter('address', ParameterType::Text, 'For feed, json and page the web address, in which {key} stands for the key; for mail the sender, such as news@example.com or @example.com', required: false),
            new Parameter('minutes', ParameterType::Integer, 'How often to fetch it: 10 to 1440', required: false),
            new Parameter('header', ParameterType::Text, 'For feed, json and page: a line to send along, such as "X-Api-Key: {key}"', required: false),
            new Parameter('fields', ParameterType::Text, 'For json and webhook: where the parts are if they have unusual names, such as "items=data.list title=headline link=url text=summary time=date id=code". For page: which links are news, such as "link=/news/*"', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $source = $this->sources->getLocked($arguments->text('name'), $context->changes);
        $values = SourceOptions::given($arguments, $source->type, $source);
        if ($values === []) {
            throw new CommandError('Give at least one of title, address, minutes, header and fields.');
        }
        $context->changes->put(Sources::TABLE, ['name' => $source->name], $values);

        return new Outcome(\sprintf('The source "%s" is changed.', $source->name));
    }
}
