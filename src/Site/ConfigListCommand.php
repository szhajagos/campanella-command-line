<?php

declare(strict_types=1);

namespace Campanella\Site;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class ConfigListCommand implements Command
{
    public function __construct(private Settings $settings) {}

    public function definition(): Definition
    {
        return new Definition('config.list', 'config list', 'Lists the settings of the site', 'config.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = [];
        foreach ($this->settings->all() as $name => $value) {
            $rows[] = ['setting' => $name, 'value' => $value];
        }

        return new Outcome('', $rows);
    }
}
