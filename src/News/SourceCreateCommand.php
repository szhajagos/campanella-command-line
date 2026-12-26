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

final class SourceCreateCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('source.create', 'source create {name}', 'Adds a news source', 'source.manage', [
            new Parameter('name', ParameterType::Name, 'Short name of the source for commands'),
            new Parameter('type', ParameterType::Name, 'feed (RSS or Atom), json (an API), page (a web page with a list of news), mail or webhook'),
            new Parameter('title', ParameterType::Text, 'Name that readers see below an article', required: false),
            new Parameter('address', ParameterType::Text, 'For feed, json and page the web address, in which {key} stands for the key; for mail the sender, such as news@example.com or @example.com', required: false),
            new Parameter('minutes', ParameterType::Integer, 'How often to fetch it: 10 to 1440; by default 30, for a page 60', required: false),
            new Parameter('header', ParameterType::Text, 'For feed, json and page: a line to send along, such as "X-Api-Key: {key}"', required: false),
            new Parameter('fields', ParameterType::Text, 'For json and webhook: where the parts are if they have unusual names, such as "items=data.list title=headline link=url text=summary time=date id=code". For page: which links are news, such as "link=/news/*"', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = $arguments->text('name');
        $type = SourceType::fromName($arguments->text('type'));
        $values = SourceOptions::given($arguments, $type);
        if ($type !== SourceType::Webhook && !isset($values['address'])) {
            throw new CommandError(\sprintf('A source of the type %s needs "address". Try: help source.create', $type->value));
        }
        $context->changes->create(Sources::TABLE, ['name' => $name], [
            'type' => $type->value,
            'title' => $name,
            'address' => '',
            'minutes' => $type->usualMinutes(),
            'header' => '',
            'fields' => '',
            'paused' => 0,
            ...$values,
        ]);

        return new Outcome(\sprintf('The source "%s" is added. ', $name) . SourceOptions::nextStep($name, $type, $values));
    }
}
