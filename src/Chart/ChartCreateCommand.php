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

final class ChartCreateCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('chart.create', 'chart create {name}', 'Creates a chart or infographic from data', 'content.write', [
            new Parameter('name', ParameterType::Name, 'Name of the new chart'),
            new Parameter('type', ParameterType::Name, 'line (change over time), bar (amounts), dots (parts of a small whole), timeline (events) or figures (large numbers)'),
            ...ChartOptions::parameters(new: true),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $name = $arguments->text('name');
        $type = ChartType::fromName($arguments->text('type'));
        $values = [...['subtitle' => '', 'unit' => '', 'highlight' => ''], ...ChartOptions::given($arguments)];
        ChartOptions::check(new Chart(
            $name,
            $type,
            $values['title'],
            $values['subtitle'],
            $values['data'],
            $values['unit'],
            $values['highlight'],
            $values['source'],
            $values['link'],
        ));
        $context->changes->create(Charts::TABLE, ['name' => $name], ['type' => $type->value, ...$values]);

        return new Outcome(\sprintf('The chart "%s" is created. To show it: article set <slug> charts=%1$s, or block create region=<name> type=chart chart=%1$s', $name));
    }
}
