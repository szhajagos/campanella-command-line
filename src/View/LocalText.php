<?php

declare(strict_types=1);

namespace Campanella\View;

use Campanella\Chart\ChartDate;
use Campanella\Chart\Point;

/**
 * Numbers and dates of charts as the readers of the site write them.
 */
final class LocalText
{
    private const array MONTHS = [
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'hu' => ['január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december'],
    ];
    private const array SHORT_MONTHS = [
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'hu' => ['jan.', 'febr.', 'márc.', 'ápr.', 'máj.', 'jún.', 'júl.', 'aug.', 'szept.', 'okt.', 'nov.', 'dec.'],
    ];

    public static function number(float $value, int $decimals, string $language): string
    {
        // Four digits stay together in Hungarian.
        $text = self::isHungarian($language)
            ? number_format($value, $decimals, ',', abs($value) >= 10_000 ? "\u{A0}" : '')
            : number_format($value, $decimals);

        return str_replace('-', "\u{2212}", $text);
    }

    /**
     * The value with as many decimals as it was given with, and its unit.
     */
    public static function amount(Point $point, string $unit, string $language): string
    {
        return self::number($point->value ?? 0.0, $point->decimals, $language) . ($unit === '' || $unit === '%' ? $unit : "\u{A0}" . $unit);
    }

    public static function month(int $number, string $language, bool $short = false): string
    {
        return ($short ? self::SHORT_MONTHS : self::MONTHS)[self::isHungarian($language) ? 'hu' : 'en'][$number - 1];
    }

    public static function date(ChartDate $date, string $language): string
    {
        $isHungarian = self::isHungarian($language);
        $quarter = intdiv($date->month() + 2, 3);
        $month = self::month($date->month(), $language);

        return match ($date->precision) {
            'year' => (string) $date->year(),
            'quarter' => \sprintf($isHungarian ? '%d. %d. negyedév' : '%d Q%d', $date->year(), $quarter),
            'month' => $isHungarian ? \sprintf('%d. %s', $date->year(), $month) : \sprintf('%s %d', $month, $date->year()),
            default => $isHungarian
                ? \sprintf('%d. %s %d.', $date->year(), $month, $date->day())
                : \sprintf('%d %s %d', $date->day(), $month, $date->year()),
        };
    }

    /**
     * Without the year, for places that show it already.
     */
    public static function shortDate(ChartDate $date, string $language): string
    {
        $isHungarian = self::isHungarian($language);

        return match ($date->precision) {
            'year' => (string) $date->year(),
            'quarter' => \sprintf($isHungarian ? '%d. negyedév' : 'Q%d', intdiv($date->month() + 2, 3)),
            'month' => self::month($date->month(), $language),
            default => $isHungarian
                ? \sprintf('%s %d.', self::month($date->month(), $language, short: true), $date->day())
                : \sprintf('%d %s', $date->day(), self::month($date->month(), $language, short: true)),
        };
    }

    private static function isHungarian(string $language): bool
    {
        return explode('-', $language)[0] === 'hu';
    }
}
