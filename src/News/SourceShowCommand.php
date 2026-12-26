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

final readonly class SourceShowCommand implements Command
{
    public function __construct(private Sources $sources) {}

    public function definition(): Definition
    {
        return new Definition('source.show', 'source show {name}', 'Shows the settings of a news source', 'source.read', [
            new Parameter('name', ParameterType::Name, 'Name of the source, see source list'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $source = $this->sources->get($arguments->text('name'));
        $fields = [];
        foreach ($source->fields as $part => $path) {
            $fields[] = $part . '=' . $path;
        }

        return new Outcome('', [[
            'source' => $source->name,
            'type' => $source->type->value,
            'title' => $source->title,
            'address' => $source->type === SourceType::Webhook ? SourceOptions::WEBHOOKS . $source->name : $source->address,
            'minutes' => $source->type->isFetched() ? $source->minutes : '',
            'header' => $source->header,
            'fields' => implode(' ', $fields),
            'status' => $source->status(),
            'last_try_utc' => $source->triedAt?->format('Y-m-d H:i') ?? '',
            'last_success_utc' => $source->succeededAt?->format('Y-m-d H:i') ?? '',
        ]], fromOutside: $source->error !== '');
    }
}
