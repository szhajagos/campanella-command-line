<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\Chart;

use Campanella\Chart\ChartData;
use Campanella\Chart\ChartType;
use Campanella\Command\CommandError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ChartDataTest extends TestCase
{
    public function testDatesAreSortedAndDecimalsAreKept(): void
    {
        $points = ChartData::parse(ChartType::Line, "\n2026-11: 2,20\r\n 2026-02 : -1.4\n\n");

        self::assertSame(['2026-02', '2026-11'], array_column($points, 'label'));
        self::assertSame([-1.4, 2.2], array_column($points, 'value'));
        self::assertSame([1, 2], array_column($points, 'decimals'));
    }

    public function testColonsMayBePartOfTheText(): void
    {
        self::assertSame('Arány 2:1', ChartData::parse(ChartType::Bar, 'Arány 2:1: 5')[0]->label);
        self::assertSame('Kezdés: 10:30', ChartData::parse(ChartType::Timeline, "2026: Kezdés: 10:30\n2027: Vége")[0]->text);
    }

    #[DataProvider('mistakes')]
    public function testMistakes(ChartType $type, string $data, string $message): void
    {
        $this->expectException(CommandError::class);
        $this->expectExceptionMessage($message);

        ChartData::parse($type, $data);
    }

    /**
     * @return iterable<string, array{ChartType, string, string}>
     */
    public static function mistakes(): iterable
    {
        yield 'nothing' => [ChartType::Bar, "\n", 'needs 1 to 20 lines'];
        yield 'one point' => [ChartType::Line, '2026: 1', 'needs 2 to 1000 lines'];
        yield 'no colon' => [ChartType::Bar, "A: 1\nB 2", 'Line 2 of the data must look like'];
        yield 'no date' => [ChartType::Line, "2026-13: 1\n2026-12: 2", 'Line 1 of the data must start with a date'];
        yield 'impossible day' => [ChartType::Timeline, "2026-02-30: a\n2026-12: b", 'must start with a date'];
        yield 'mixed dates' => [ChartType::Line, "2026: 1\n2026-12: 2", 'must all be years'];
        yield 'same label' => [ChartType::Bar, "A: 1\nA: 2", 'the same label'];
        yield 'unit' => [ChartType::Bar, 'A: 5 Ft', 'a number without unit'];
        yield 'negative bar' => [ChartType::Bar, 'A: -5', 'is negative'];
        yield 'half dot' => [ChartType::Dots, "A: 1.5\nB: 1", 'a whole number'];
        yield 'too many dots' => [ChartType::Dots, "A: 99\nB: 2", '1 to 100 pieces'];
    }
}
