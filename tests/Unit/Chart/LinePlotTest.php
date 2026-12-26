<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\Chart;

use Campanella\Chart\Chart;
use Campanella\Chart\ChartType;
use Campanella\Chart\LinePlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LinePlotTest extends TestCase
{
    /**
     * @param list<string> $axis
     */
    #[DataProvider('axes')]
    public function testTheAxisIsRoundAndHoldsEveryPoint(string $data, array $axis, bool $fromZero): void
    {
        $plot = self::plot($data);

        self::assertSame($axis, array_column($plot->lines, 'text'));
        self::assertSame($fromZero, $plot->fromZero);
        foreach ($plot->points as $point) {
            self::assertGreaterThanOrEqual($plot->lines[\count($plot->lines) - 1]['y'], $point['y']);
            self::assertLessThanOrEqual($plot->lines[0]['y'], $point['y']);
            self::assertGreaterThanOrEqual($plot->left, $point['x']);
            self::assertLessThanOrEqual($plot->right, $point['x']);
        }
    }

    /**
     * @return iterable<string, array{string, list<string>, bool}>
     */
    public static function axes(): iterable
    {
        yield 'from zero' => ["2025: 5.6\n2026: 1.2", ['0', '2', '4', '6'], true];
        yield 'far from zero' => ["2025: 390\n2026: 410", ['390', '395', '400', '405', '410'], false];
        yield 'below zero' => ["2025: -2\n2026: 2", ['−2', '−1', '0', '1', '2'], true];
        yield 'always zero' => ["2025: 0\n2026: 0", ['0,00', '0,25', '0,50', '0,75', '1,00'], true];
        yield 'always the same' => ["2025: 5\n2026: 5", ['5,00', '5,25', '5,50', '5,75', '6,00'], false];
        yield 'quarters of a number' => ["2025: 0\n2026: 1", ['0,00', '0,25', '0,50', '0,75', '1,00'], true];
        yield 'large' => ["2025: 100000\n2026: 745900", ["0", "200\u{A0}000", "400\u{A0}000", "600\u{A0}000", "800\u{A0}000"], true];
    }

    public function testPointsStandAccordingToTheirDates(): void
    {
        $plot = self::plot("2026-01-01: 1\n2026-01-02: 1\n2026-01-11: 1");

        self::assertEqualsWithDelta(0.1, ($plot->points[1]['x'] - $plot->left) / ($plot->right - $plot->left), 0.01);
        self::assertSame(['jan.'], array_column($plot->periods, 'text'));
    }

    public function testTheLastHighestAndLowestNumbersAreWrittenOut(): void
    {
        $plot = self::plot("2020: 1\n2021: 5.5\n2022: 3\n2023: 0.5\n2024: 2\n2025: 2\n2026: 2.0");

        self::assertSame(['2,0%', '5,5%', '0,5%'], array_column($plot->marks, 'text'));
        self::assertSame('2026', $plot->marks[0]['note']);
        self::assertSame('2023: 0,5%', $plot->points[3]['name']);
    }

    private static function plot(string $data): LinePlot
    {
        return new LinePlot(new Chart('a', ChartType::Line, 'A', '', $data, '%', '', 'KSH', ''), 640, 300, 'hu');
    }
}
