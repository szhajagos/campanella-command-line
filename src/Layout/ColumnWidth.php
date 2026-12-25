<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\CommandError;

final class ColumnWidth
{
    public static function check(int $width): int
    {
        return $width >= 1 && $width <= 12
            ? $width
            : throw new CommandError('The width of a column must be between 1 and 12.');
    }
}
