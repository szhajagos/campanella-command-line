<?php

declare(strict_types=1);

namespace Campanella\Site;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final class ConfigSetCommand implements Command
{
    private const int MAXIMUM_LENGTH = 1000;

    public function definition(): Definition
    {
        return new Definition('config.set', 'config set {name} {value}', 'Changes a setting of the site', 'config.edit', [
            new Parameter('name', ParameterType::Text, 'Name of the setting, such as site.name'),
            new Parameter('value', ParameterType::Text, 'The new value'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $setting = Setting::fromName($arguments->text('name'));
        $value = $setting->check($arguments->text('value'));
        if (mb_strlen($value) > self::MAXIMUM_LENGTH) {
            throw new CommandError(\sprintf('The value can be at most %d characters long.', self::MAXIMUM_LENGTH));
        }

        $context->changes->put(Settings::TABLE, ['name' => $setting->value], ['value' => $value]);

        return new Outcome(\sprintf('%s is now "%s".', $setting->value, $value));
    }
}
