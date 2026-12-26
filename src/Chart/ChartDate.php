<?php

declare(strict_types=1);

namespace Campanella\Chart;

/**
 * A year, quarter, month or day on a chart.
 */
final readonly class ChartDate
{
    private function __construct(
        public \DateTimeImmutable $start,
        public string $precision,
    ) {}

    /**
     * @param string $text such as 2026, 2026-Q3, 2026-11 or 2026-11-30
     */
    public static function parse(string $text): ?self
    {
        if (preg_match('/^([1-9]\d{3})(?:-(?:Q([1-4])|(\d{2})(?:-(\d{2}))?))?$/D', $text, $match, \PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }
        $quarter = $match[2] ?? null;
        $month = $quarter === null ? (int) ($match[3] ?? 1) : (int) $quarter * 3 - 2;
        $day = (int) ($match[4] ?? 1);
        if (!checkdate($month, $day, (int) $match[1])) {
            return null;
        }

        return new self(
            new \DateTimeImmutable(\sprintf('%s-%02d-%02d', $match[1], $month, $day), new \DateTimeZone('UTC')),
            match (true) {
                $quarter !== null => 'quarter',
                isset($match[4]) => 'day',
                isset($match[3]) => 'month',
                default => 'year',
            },
        );
    }

    public function year(): int
    {
        return (int) $this->start->format('Y');
    }

    public function month(): int
    {
        return (int) $this->start->format('n');
    }

    public function day(): int
    {
        return (int) $this->start->format('j');
    }

    /** Days since 1970, to place it on an axis. */
    public function position(): int
    {
        return intdiv($this->start->getTimestamp(), 86_400);
    }
}
