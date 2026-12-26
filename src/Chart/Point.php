<?php

declare(strict_types=1);

namespace Campanella\Chart;

/**
 * One line of the data of a chart.
 */
final readonly class Point
{
    /**
     * @param string         $label    as it was written
     * @param string         $text     the part after the label: a number, an event or an explanation
     * @param float|null     $value    null if the chart does not show numbers
     * @param int            $decimals how many of them were written
     * @param ChartDate|null $date     null if the label is not a date
     */
    public function __construct(
        public string $label,
        public string $text,
        public ?float $value = null,
        public int $decimals = 0,
        public ?ChartDate $date = null,
    ) {}
}
