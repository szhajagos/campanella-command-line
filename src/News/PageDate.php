<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Dates as web pages show them to readers, in English, Hungarian or numbers.
 */
final class PageDate
{
    private const array MONTHS = [
        'jan' => 1, 'feb' => 2, 'már' => 3, 'mar' => 3, 'ápr' => 4, 'apr' => 4, 'máj' => 5, 'may' => 5, 'jún' => 6, 'jun' => 6,
        'júl' => 7, 'jul' => 7, 'aug' => 8, 'sze' => 9, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];
    private const string MONTH = '(?<month>jan(?:uár|uary)?|feb(?:ruár|ruary)?|márc(?:ius)?|mar(?:ch)?|ápr(?:ilis)?|apr(?:il)?|máj(?:us)?|may|jún(?:ius)?|june?'
        . '|júl(?:ius)?|july?|aug(?:usztus|ust)?|szept(?:ember)?|sept?(?:ember)?|okt(?:óber)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?';
    private const string YEAR = '(?<year>(?:19|20)\d\d)';
    private const string DAY = '(?<day>\d{1,2})';
    private const string TIME = '(?:\.?,?(?:\s+|T)(?<hour>\d{1,2}):(?<minute>\d\d)(?::\d\d(?:\.\d+)?)?(?<zone>Z|[+-]\d\d:?\d\d)?)?\.?';

    /**
     * Reads the date at the beginning or at the end of a text. One within a sentence says when something happens, not when it was written.
     */
    public static function read(string $text, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        foreach (self::patterns() as $pattern) {
            if (preg_match($pattern, $text, $match, \PREG_UNMATCHED_AS_NULL) !== 1) {
                continue;
            }
            $month = $match['month'] ?? '';
            $month = ctype_digit($month) ? (int) $month : self::MONTHS[mb_substr(mb_strtolower($month), 0, 3)] ?? 0;
            [$year, $day, $hour, $minute] = [(int) $match['year'], (int) $match['day'], (int) ($match['hour'] ?? 0), (int) ($match['minute'] ?? 0)];
            if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59) {
                continue;
            }
            $zone = $match['zone'] ?? '';
            $date = \sprintf('%d-%02d-%02d', $year, $month, $day);

            // Without a time of day it is the day that counts, wherever the reader is.
            return !isset($match['hour'])
                ? self::day($date, $timezone)
                : new \DateTimeImmutable(\sprintf('%s %02d:%02d%s', $date, $hour, $minute, $zone), $timezone);
        }

        return null;
    }

    /**
     * The text without a date at its beginning or end.
     */
    public static function strip(string $text): string
    {
        foreach (self::patterns() as $pattern) {
            $text = (string) preg_replace($pattern, '', $text, 1);
        }

        return trim($text, " \t\n|·•–—-");
    }

    /**
     * The start of a day, or now if it is today.
     */
    public static function day(string $date, \DateTimeZone $timezone): \DateTimeImmutable
    {
        $now = new \DateTimeImmutable('now', $timezone);

        return $now->format('Y-m-d') === $date ? $now : new \DateTimeImmutable($date, $timezone);
    }

    /**
     * @return iterable<string>
     */
    private static function patterns(): iterable
    {
        foreach ([
            self::YEAR . '(?:\.\s?|-|\/)(?<month>\d{1,2})(?:\.\s?|-|\/)' . self::DAY . '(?!\d)' . self::TIME,
            self::YEAR . '\.?\s' . self::MONTH . '\s?' . self::DAY . '(?!\d)' . self::TIME,
            '(?<!\d)' . self::DAY . '\.\s?(?<month>\d{1,2})\.\s?' . self::YEAR . '(?!\d)' . self::TIME,
            '(?<!\d)' . self::DAY . '(?:st|nd|rd|th|\.)?\s' . self::MONTH . ',?\s' . self::YEAR . '(?!\d)' . self::TIME,
            '(?<!\p{L})' . self::MONTH . '\s' . self::DAY . '(?:st|nd|rd|th)?,?\s' . self::YEAR . '(?!\d)' . self::TIME,
        ] as $date) {
            yield '/^\s*[(\[]?' . $date . '[)\]]?(?![-\p{Ll}])/iu';
            yield '/' . $date . '[)\]]?\s*$/iu';
        }
    }
}
