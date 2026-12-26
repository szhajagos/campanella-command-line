<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\CommandError;

enum ChartType: string
{
    /** How a number changes over time. */
    case Line = 'line';

    /** Compares a few amounts. */
    case Bar = 'bar';

    /** Parts of a small whole, one dot for each piece. */
    case Dots = 'dots';

    /** Events in their order. */
    case Timeline = 'timeline';

    /** A few large numbers with an explanation. */
    case Figures = 'figures';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no chart type named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    /**
     * What a line of the data looks like.
     */
    public function example(): string
    {
        return match ($this) {
            self::Line => '2026-11: 2.2',
            self::Bar => 'November: 263',
            self::Dots => 'Filled: 12',
            self::Timeline => '2026-12-15: The council meets',
            self::Figures => '5.5%: base rate since August',
        };
    }
}
