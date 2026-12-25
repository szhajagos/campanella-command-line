<?php

declare(strict_types=1);

namespace Campanella\Site;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final class ConfigResetCommand implements Command
{
    public function definition(): Definition
    {
        return new Definition('config.reset', 'config reset {name}', 'Returns a setting to its default', 'config.edit', [
            new Parameter('name', ParameterType::Text, 'Name of the setting, such as site.name'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $setting = Setting::fromName($arguments->text('name'));
        $context->changes->delete(Settings::TABLE, ['name' => $setting->value]);

        return new Outcome(\sprintf('%s has its default value, "%s".', $setting->value, $setting->default()));
    }
}
