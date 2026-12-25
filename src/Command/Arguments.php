<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Validated arguments of a command.
 */
final readonly class Arguments
{
    /**
     * @param array<string, string|int|bool> $values
     */
    public function __construct(public array $values) {}

    public function text(string $name): string
    {
        return $this->optionalText($name) ?? throw new \LogicException(\sprintf('"%s" is not required.', $name));
    }

    public function optionalText(string $name): ?string
    {
        $value = $this->values[$name] ?? null;

        return \is_string($value) || $value === null
            ? $value
            : throw new \LogicException(\sprintf('"%s" is not a text argument.', $name));
    }

    public function integer(string $name): int
    {
        return $this->optionalInteger($name) ?? throw new \LogicException(\sprintf('"%s" is not required.', $name));
    }

    public function optionalInteger(string $name): ?int
    {
        $value = $this->values[$name] ?? null;

        return \is_int($value) || $value === null
            ? $value
            : throw new \LogicException(\sprintf('"%s" is not an integer argument.', $name));
    }
}
