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

final readonly class NewsShowCommand implements Command
{
    private const int MAXIMUM = 20;

    public function __construct(private Reports $reports) {}

    public function definition(): Definition
    {
        return new Definition('news.show', 'news show {news}', 'Shows one or more news items with their texts and links', 'news.read', [
            new Parameter('news', ParameterType::Text, 'Numbers from the news list, such as "12 13"'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $texts = $rows = [];
        $numbers = Reports::numbers($arguments->text('news'));
        if (\count($numbers) > self::MAXIMUM) {
            throw new CommandError(\sprintf('At most %d at once.', self::MAXIMUM));
        }
        foreach ($numbers as $number) {
            $report = $this->reports->get($number);
            $texts[] = rtrim(\sprintf("[%d] %s\n\n%s", $report->id, $report->title, $report->text));
            $rows[] = [
                'news' => $report->id,
                'source' => $report->sourceTitle,
                'link' => $report->link,
                'published_utc' => $report->publishedAt,
                'corrected_utc' => $report->correctedAt ?? '',
                'status' => $report->status(),
                'told_also_by' => implode(', ', array_map(static fn(Report $other): string => \sprintf('%d (%s)', $other->id, $other->sourceTitle), $this->reports->same($report))),
            ];
        }

        return new Outcome(implode("\n\n\n", $texts), $rows, fromOutside: true);
    }
}
