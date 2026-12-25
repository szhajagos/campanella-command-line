<?php

declare(strict_types=1);

namespace Campanella\Command;

enum ParameterType: string
{
    case Text = 'text';
    case Integer = 'integer';
    case Boolean = 'boolean';

    /**
     * Converts a value from the text or the JSON form; null means it does not fit.
     */
    public function convert(mixed $value): string|int|bool|null
    {
        return match ($this) {
            self::Text => \is_string($value) && preg_match('//u', $value) === 1 ? $value : null,
            self::Integer => \is_int($value) || \is_string($value)
                ? filter_var($value, \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE)
                : null,
            self::Boolean => match ($value) {
                true, 'true' => true,
                false, 'false' => false,
                default => null,
            },
        };
    }
}
