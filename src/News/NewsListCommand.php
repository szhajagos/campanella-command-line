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

final readonly class NewsListCommand implements Command
{
    public function __construct(private Reports $reports, private Sources $sources) {}

    public function definition(): Definition
    {
        return new Definition('news.list', 'news list', 'Lists the news that has arrived from the sources, the latest first', 'news.read', [
            new Parameter('status', ParameterType::Name, 'new (default), used, dismissed, duplicate or all', required: false),
            new Parameter('source', ParameterType::Name, 'Only from this source', required: false),
            new Parameter('search', ParameterType::Text, 'Only with all of these words', required: false),
            new Parameter('before', ParameterType::Integer, 'Only news with a smaller number, to go on with a list', required: false),
            new Parameter('limit', ParameterType::Integer, 'How many to list: 1 to 200, 30 by default', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $limit = $arguments->optionalInteger('limit') ?? 30;
        if ($limit < 1 || $limit > 200) {
            throw new CommandError('The limit must be between 1 and 200.');
        }
        $status = ReportStatus::fromName($arguments->optionalText('status') ?? ReportStatus::New->value);
        $source = $arguments->optionalText('source');
        $reports = $this->reports->latest($limit, $status, $source, $arguments->optionalText('search'), $arguments->optionalInteger('before'));
        if ($reports === [] && $source !== null) {
            $this->sources->get($source);
        }

        return new Outcome($reports === [] ? 'There is no such news.' : '', array_map(static fn(Report $report): array => [
            'news' => $report->id,
            'source' => $report->source,
            'title' => $report->title,
            'published_utc' => $report->publishedAt,
            'status' => $report->status(),
            'duplicates' => $report->duplicates,
        ], $reports), fromOutside: $reports !== []);
    }
}
