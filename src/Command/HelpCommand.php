<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class HelpCommand implements Command
{
    public function __construct(private Registry $registry) {}

    public function definition(): Definition
    {
        return new Definition('help', 'help {command}', 'Lists the commands you may use, or explains one', 'help.read', [
            new Parameter('command', ParameterType::Text, 'Name of the command, such as config.set', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        if (!isset($arguments->values['command'])) {
            $allowed = array_filter(
                $this->registry->definitions,
                static fn(Definition $definition): bool => $context->actor->can($definition->permission),
            );

            return new Outcome('', array_map(
                static fn(Definition $definition): array => [
                    'command' => $definition->name,
                    'usage' => $definition->usage(),
                    'description' => $definition->description,
                ],
                array_values($allowed),
            ));
        }

        $name = $arguments->text('command');
        $definition = $this->registry->definitions[$name]
            ?? throw new CommandError(\sprintf('There is no command named "%s". Try: help', $name));

        return new Outcome(
            \sprintf("%s\nUsage: %s\nPermission: %s", $definition->description, $definition->usage(), $definition->permission),
            array_map(
                static fn(Parameter $parameter): array => [
                    'argument' => $parameter->name,
                    'type' => $parameter->type->value,
                    'required' => $parameter->required ? 'yes' : 'no',
                    'description' => $parameter->description,
                ],
                array_values($definition->parameters),
            ),
        );
    }
}
