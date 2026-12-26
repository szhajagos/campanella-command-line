<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\CommandError;

/**
 * Reads the data of a chart: one "label: value" in each line.
 */
final class ChartData
{
    private const int MAXIMUM_LABEL_LENGTH = 60;
    private const int MAXIMUM_TEXT_LENGTH = 160;
    /** More dots than this cannot be counted at a glance. */
    private const int MAXIMUM_DOTS = 100;

    /**
     * @return non-empty-list<Point> dates in their order
     *
     * @throws CommandError naming the first line that does not fit
     */
    public static function parse(ChartType $type, string $data): array
    {
        $points = [];
        foreach (preg_split('/\R/u', $data) ?: [] as $index => $line) {
            if (trim($line) !== '') {
                $points[] = self::point($type, trim($line), $index + 1);
            }
        }

        [$minimum, $maximum] = match ($type) {
            ChartType::Line => [2, 1000],
            ChartType::Bar => [1, 20],
            ChartType::Dots => [2, 3],
            ChartType::Timeline => [2, 12],
            ChartType::Figures => [1, 6],
        };
        if ($points === [] || \count($points) < $minimum || \count($points) > $maximum) {
            throw new CommandError(\sprintf(
                'A chart of type %s needs %d to %d lines of data, such as "%s".',
                $type->value,
                $minimum,
                $maximum,
                $type->example(),
            ));
        }
        $labels = array_column($points, 'label');
        if ($type !== ChartType::Timeline && \count($labels) !== \count(array_unique($labels))) {
            throw new CommandError('Two lines of the data have the same label.');
        }
        if ($type === ChartType::Dots) {
            $sum = array_sum(array_column($points, 'value'));
            if ($sum < 1 || $sum > self::MAXIMUM_DOTS) {
                throw new CommandError(\sprintf('A chart of type dots shows 1 to %d pieces together. For larger numbers use type=bar.', self::MAXIMUM_DOTS));
            }
        }
        if ($type === ChartType::Line && \count(array_unique(array_map(static fn(Point $point): string => $point->date->precision ?? '', $points))) > 1) {
            throw new CommandError('The dates of a line must all be years, quarters, months or days.');
        }
        if ($type === ChartType::Line || $type === ChartType::Timeline) {
            usort($points, static fn(Point $a, Point $b): int => $a->date?->position() <=> $b->date?->position());
        }

        return $points;
    }

    private static function point(ChartType $type, string $line, int $number): Point
    {
        // The name of a bar may contain a colon, its number cannot.
        $place = $type === ChartType::Bar || $type === ChartType::Dots ? strrpos($line, ':') : strpos($line, ':');
        $label = $place === false ? '' : trim(substr($line, 0, $place));
        $text = $place === false ? '' : trim(substr($line, $place + 1));
        if ($label === '' || $text === '') {
            throw new CommandError(\sprintf('Line %d of the data must look like "%s".', $number, $type->example()));
        }
        if (mb_strlen($label) > self::MAXIMUM_LABEL_LENGTH || mb_strlen($text) > self::MAXIMUM_TEXT_LENGTH) {
            throw new CommandError(\sprintf(
                'Line %d of the data is too long: at most %d characters before the colon and %d after it.',
                $number,
                self::MAXIMUM_LABEL_LENGTH,
                self::MAXIMUM_TEXT_LENGTH,
            ));
        }
        if ($type === ChartType::Figures) {
            return new Point($label, $text);
        }

        $date = null;
        if ($type === ChartType::Line || $type === ChartType::Timeline) {
            $date = ChartDate::parse($label) ?? throw new CommandError(\sprintf(
                'Line %d of the data must start with a date such as 2026, 2026-Q3, 2026-11 or 2026-11-30.',
                $number,
            ));
            if ($type === ChartType::Timeline) {
                return new Point($label, $text, date: $date);
            }
        }

        if (preg_match('/^-?\d{1,12}(?:[.,](\d{1,4}))?$/D', $text, $match) !== 1) {
            throw new CommandError(\sprintf('Line %d of the data must end with a number without unit and spaces, such as 1250.5.', $number));
        }
        $decimals = \strlen($match[1] ?? '');
        $value = (float) str_replace(',', '.', $text);
        if ($type !== ChartType::Line && $value < 0) {
            throw new CommandError(\sprintf('Line %d of the data is negative. Only a chart of type line can show that.', $number));
        }
        if ($type === ChartType::Dots && $decimals > 0) {
            throw new CommandError(\sprintf('Line %d of the data must end with a whole number.', $number));
        }

        return new Point($label, $text, $value, $decimals, $date);
    }
}
