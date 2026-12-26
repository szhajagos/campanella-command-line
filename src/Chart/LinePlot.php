<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\View\LocalText;

/**
 * Places the parts of a line chart on a drawing of a given size.
 */
final readonly class LinePlot
{
    private const int TOP = 24;
    private const int BOTTOM = 30;
    /** Two labels closer than this would touch. */
    private const int LABEL_DISTANCE = 64;
    /** About the width of a character; the text is measured only by the browser. */
    private const float CHARACTER = 7.8;

    public float $left;
    public float $right;
    public float $bottom;

    /** Whether the axis starts at zero, so that the area below the line means something. */
    public bool $fromZero;

    /** @var list<array{y: float, text: string}> */
    public array $lines;

    /** @var list<array{x: float, text: string}> */
    public array $periods;

    /** @var list<float> where a new period starts */
    public array $borders;

    /** @var non-empty-list<array{x: float, y: float, name: string}> */
    public array $points;

    /** @var list<array{x: float, y: float, textX: float, textY: float, anchor: string, text: string, note: string}> */
    public array $marks;

    public function __construct(Chart $chart, public int $width, public int $height, string $language)
    {
        $points = $chart->points;
        $values = array_map(static fn(Point $point): float => $point->value ?? 0.0, $points);
        $days = array_map(static fn(Point $point): int => $point->date?->position() ?? 0, $points);
        $last = \count($points) - 1;

        [$low, $high, $step] = self::scale(min($values), max($values));
        $this->fromZero = $low <= 0.0 && $high >= 0.0;
        $decimals = max(0, (int) ceil(-log10($step) - 1e-9));
        $decimals += round($step * 10 ** $decimals, 6) === round($step * 10 ** $decimals) ? 0 : 1;

        $ticks = [];
        for ($index = 0; $index <= (int) round(($high - $low) / $step); ++$index) {
            $ticks[] = $low + $index * $step;
        }
        $tickTexts = array_map(static fn(float $value): string => LocalText::number($value, $decimals, $language), $ticks);

        $lastDate = $points[$last]->date;
        $note = $lastDate === null ? '' : LocalText::shortDate($lastDate, $language);
        $lastText = LocalText::amount($points[$last], $chart->unit, $language);
        $this->left = round(max(0, ...array_map(mb_strlen(...), $tickTexts)) * self::CHARACTER + 12, 1);
        $this->right = round($width - max(mb_strlen($note), mb_strlen($lastText)) * self::CHARACTER - 14, 1);
        $this->bottom = $height - self::BOTTOM;

        $span = max(1, $days[$last] - $days[0]);
        $x = fn(int $day): float => round($this->left + ($day - $days[0]) / $span * ($this->right - $this->left), 1);
        $y = fn(float $value): float => round($this->bottom - ($value - $low) / ($high - $low) * ($this->bottom - self::TOP), 1);

        $this->lines = array_map(static fn(float $value, string $text): array => ['y' => $y($value), 'text' => $text], $ticks, $tickTexts);
        $this->points = array_map(static fn(Point $point): array => [
            'x' => $x($point->date?->position() ?? 0),
            'y' => $y($point->value ?? 0.0),
            'name' => ($point->date === null ? '' : LocalText::date($point->date, $language) . ': ') . LocalText::amount($point, $chart->unit, $language),
        ], $points);
        [$this->periods, $this->borders] = $this->periods($points, $x, $language);

        $marks = [[
            'x' => $this->points[$last]['x'],
            'y' => $this->points[$last]['y'],
            'textX' => $this->points[$last]['x'] + 10,
            'textY' => $this->points[$last]['y'] + 1,
            'anchor' => 'start',
            'text' => $lastText,
            'note' => $note,
        ]];
        foreach ([[max($values), true], [min($values), false]] as [$value, $above]) {
            $index = (int) array_search($value, $values, true);
            $place = $this->points[$index];
            if (array_any($marks, static fn(array $mark): bool => abs($mark['x'] - $place['x']) < self::LABEL_DISTANCE)) {
                continue;
            }
            $textY = $above || $place['y'] + 24 > $this->bottom ? $place['y'] - 11 : $place['y'] + 22;
            $isAtEdge = $place['x'] - $this->left < 24;
            $marks[] = [
                ...['x' => $place['x'], 'y' => $place['y']],
                'textX' => $isAtEdge ? $place['x'] - 2 : $place['x'],
                'textY' => $textY,
                'anchor' => $isAtEdge ? 'start' : 'middle',
                'text' => LocalText::amount($points[$index], $chart->unit, $language),
                'note' => '',
            ];
        }
        $this->marks = $marks;
    }

    /**
     * The corners of the line for an SVG path.
     */
    public function path(): string
    {
        return 'M' . implode('L', array_map(static fn(array $point): string => $point['x'] . ' ' . $point['y'], $this->points));
    }

    /**
     * The area between the line and zero.
     */
    public function area(): string
    {
        $zero = array_find($this->lines, static fn(array $line): bool => (float) str_replace(',', '.', $line['text']) === 0.0)['y'] ?? $this->bottom;

        return $this->path() . 'L' . $this->points[\count($this->points) - 1]['x'] . ' ' . $zero . 'L' . $this->points[0]['x'] . ' ' . $zero . 'Z';
    }

    /**
     * @return array{float, float, float} the ends of the axis and the distance of its lines, all of them round
     */
    private static function scale(float $minimum, float $maximum): array
    {
        // Numbers far from zero would become a flat line.
        $minimum = $minimum > 0.0 && $minimum < 0.6 * $maximum ? 0.0 : $minimum;
        $maximum = $maximum < 0.0 && $maximum > 0.6 * $minimum ? 0.0 : $maximum;
        $range = $maximum - $minimum ?: max(1.0, abs($maximum) / 10);
        $maximum = $minimum + $range;

        $power = 10 ** floor(log10($range / 4));
        $step = $power * array_find([1.0, 2.0, 2.5, 5.0, 10.0], static fn(float $factor): bool => $factor * $power >= $range / 4 - 1e-9);
        $low = floor($minimum / $step + 1e-9) * $step;
        $high = ceil($maximum / $step - 1e-9) * $step;

        return [$low, $high, $step];
    }

    /**
     * The years, or the months if everything happened within one year, below the axis.
     *
     * @param non-empty-list<Point> $points
     * @param \Closure(int): float  $x
     *
     * @return array{list<array{x: float, text: string}>, list<float>}
     */
    private function periods(array $points, \Closure $x, string $language): array
    {
        $groups = [];
        $isOneYear = $points[0]->date?->year() === $points[\count($points) - 1]->date?->year();
        foreach ($points as $point) {
            if ($point->date !== null) {
                $name = $isOneYear ? LocalText::month($point->date->month(), $language, short: true) : (string) $point->date->year();
                $groups[$name][] = $x($point->date->position());
            }
        }

        $labels = $borders = [];
        $free = 0.0;
        $end = null;
        foreach ($groups as $name => $places) {
            $middle = round(($places[0] + $places[\count($places) - 1]) / 2, 1);
            $half = mb_strlen((string) $name) * self::CHARACTER / 2;
            if ($middle - $half >= $free) {
                $labels[] = ['x' => $middle, 'text' => (string) $name];
                $free = $middle + $half + 8;
            }
            // With one point in each period the borders would only be noise.
            if ($end !== null && !$isOneYear && \count($points) >= 3 * \count($groups)) {
                $borders[] = round(($end + $places[0]) / 2, 1);
            }
            $end = $places[\count($places) - 1];
        }

        return [$labels, $borders];
    }
}
