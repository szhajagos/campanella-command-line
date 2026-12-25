<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class LayoutListCommand implements Command
{
    public function __construct(private Layouts $layouts) {}

    public function definition(): Definition
    {
        return new Definition('layout.list', 'layout list', 'Lists the layouts', 'layout.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = [];
        foreach ($this->layouts->names() as $name) {
            $regions = array_column($this->layouts->get($name)->regions, 'name');
            $rows[] = ['layout' => $name, 'regions' => implode(', ', $regions)];
        }

        return new Outcome($rows === [] ? 'There are no layouts yet. Try: layout create home' : '', $rows);
    }
}
