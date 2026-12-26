<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ChartShowCommand implements Command
{
    public function __construct(private Charts $charts) {}

    public function definition(): Definition
    {
        return new Definition('chart.show', 'chart show {name}', 'Shows the settings and the data of a chart', 'content.read', [
            new Parameter('name', ParameterType::Name, 'Name of the chart, see chart list'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $chart = $this->charts->get($arguments->text('name'));

        return new Outcome($chart->data, [[
            'chart' => $chart->name,
            'type' => $chart->type->value,
            'title' => $chart->title,
            'subtitle' => $chart->subtitle,
            'unit' => $chart->unit,
            'highlight' => $chart->highlight,
            'source' => trim($chart->source . ' ' . $chart->link),
            'articles' => implode(', ', $this->charts->articlesWith($chart->name)),
            'blocks' => implode(', ', $this->charts->blocksWith($chart->name)),
        ]]);
    }
}
