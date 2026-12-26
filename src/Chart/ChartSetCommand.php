<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ChartSetCommand implements Command
{
    public function __construct(private Charts $charts) {}

    public function definition(): Definition
    {
        // Published articles show the change at once, so it needs the right to publish.
        return new Definition('chart.set', 'chart set {name}', 'Changes a chart; visitors see it at once', 'content.publish', [
            new Parameter('name', ParameterType::Name, 'Name of the chart, see chart list'),
            ...ChartOptions::parameters(new: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $values = ChartOptions::given($arguments);
        if ($values === []) {
            throw new CommandError('Give at least one of title, data, source, subtitle, unit and highlight.');
        }
        $chart = $this->charts->get($arguments->text('name'));
        ChartOptions::check(new Chart(
            $chart->name,
            $chart->type,
            $values['title'] ?? $chart->title,
            $values['subtitle'] ?? $chart->subtitle,
            $values['data'] ?? $chart->data,
            $values['unit'] ?? $chart->unit,
            $values['highlight'] ?? $chart->highlight,
            $values['source'] ?? $chart->source,
            $values['link'] ?? $chart->link,
        ));
        $context->changes->put(Charts::TABLE, ['name' => $chart->name], $values);

        return new Outcome(\sprintf('The chart "%s" is changed.', $chart->name));
    }
}
