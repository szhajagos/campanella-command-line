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

final readonly class ChartRemoveCommand implements Command
{
    public function __construct(private Charts $charts) {}

    public function definition(): Definition
    {
        return new Definition('chart.remove', 'chart remove {name}', 'Removes a chart that nothing shows', 'content.write', [
            new Parameter('name', ParameterType::Name, 'Name of the chart, see chart list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $chart = $this->charts->get($arguments->text('name'));
        $articles = $this->charts->articlesWith($chart->name);
        if ($articles !== []) {
            throw new CommandError(\sprintf('The chart "%s" is still in use by: %s.', $chart->name, implode(', ', $articles)));
        }
        $blocks = $this->charts->blocksWith($chart->name);
        if ($blocks !== []) {
            throw new CommandError(\sprintf('The chart "%s" is still shown by block %s.', $chart->name, implode(', ', $blocks)));
        }
        $context->changes->delete(Charts::TABLE, ['name' => $chart->name]);

        return new Outcome(\sprintf('The chart "%s" is removed.', $chart->name));
    }
}
