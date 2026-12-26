<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class SourceListCommand implements Command
{
    public function __construct(private Sources $sources, private Reports $reports) {}

    public function definition(): Definition
    {
        return new Definition('source.list', 'source list', 'Lists the news sources and how their last visit went', 'source.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $waiting = $this->reports->waiting();
        $sources = $this->sources->all();
        $rows = array_map(static fn(Source $source): array => [
            'source' => $source->name,
            'type' => $source->type->value,
            'title' => $source->title,
            'status' => $source->status(),
            'last_success_utc' => $source->succeededAt?->format('Y-m-d H:i') ?? '',
            'new' => $waiting[$source->name] ?? 0,
        ], $sources);

        return new Outcome($rows === [] ? 'There are no sources yet. Try: source create example type=feed address=https://example.com/rss' : '', $rows, fromOutside: array_any($sources, static fn(Source $source): bool => $source->error !== ''));
    }
}
