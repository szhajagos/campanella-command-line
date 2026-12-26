<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class ChartListCommand implements Command
{
    public function __construct(private Charts $charts) {}

    public function definition(): Definition
    {
        return new Definition('chart.list', 'chart list', 'Lists the charts and the articles that show them', 'content.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = array_map(fn(Chart $chart): array => [
            'chart' => $chart->name,
            'type' => $chart->type->value,
            'title' => $chart->title,
            'articles' => implode(', ', $this->charts->articlesWith($chart->name)),
        ], $this->charts->all());

        return new Outcome($rows === [] ? 'There are no charts yet. Try: help chart.create' : '', $rows);
    }
}
