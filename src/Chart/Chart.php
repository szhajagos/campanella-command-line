<?php

declare(strict_types=1);

namespace Campanella\Chart;

/**
 * A chart or infographic. It is stored as data and drawn when a page is shown.
 */
final readonly class Chart
{
    /** @var non-empty-list<Point> */
    public array $points;

    /**
     * @param string $data      one "label: value" in each line
     * @param string $unit      stands after the numbers
     * @param string $highlight label of the bar that matters; empty if all of them do
     * @param string $link      address of the source; empty if it has none
     */
    public function __construct(
        public string $name,
        public ChartType $type,
        public string $title,
        public string $subtitle,
        public string $data,
        public string $unit,
        public string $highlight,
        public string $source,
        public string $link,
    ) {
        $this->points = ChartData::parse($type, $data);
    }

    public function maximum(): float
    {
        return max(0.0, ...array_map(static fn(Point $point): float => $point->value ?? 0.0, $this->points));
    }
}
