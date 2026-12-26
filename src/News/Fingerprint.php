<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * The words of a news item, to find out whether another one tells the same.
 */
final readonly class Fingerprint
{
    private const int COMPARED_CHARACTERS = 1000;
    private const int MINIMUM_WORDS = 4;
    private const float SAME_TITLE = 0.8;
    /** Seconds; a similar title a day later is usual, such as those of a daily weather report. */
    private const int SAME_TIME = 12 * 3600;
    private const int MINIMUM_PHRASES = 20;
    private const float SAME_TEXT = 0.6;

    /** @var array<string, true> */
    private array $title;
    /** @var list<string> */
    private array $numbers;
    /** @var array<string, true> three words each */
    private array $phrases;

    public function __construct(string $title, string $text, private \DateTimeImmutable $publishedAt)
    {
        $words = self::words($title);
        $this->title = array_fill_keys($words, true);
        $numbers = array_filter($words, ctype_digit(...));
        sort($numbers);
        $this->numbers = $numbers;

        $words = self::words(mb_substr($text, 0, self::COMPARED_CHARACTERS));
        $phrases = [];
        for ($index = 2; $index < \count($words); ++$index) {
            $phrases[$words[$index - 2] . ' ' . $words[$index - 1] . ' ' . $words[$index]] = true;
        }
        $this->phrases = $phrases;
    }

    public function isLike(self $other): bool
    {
        return $this->hasTitleOf($other) || $this->hasTextOf($other);
    }

    private function hasTitleOf(self $other): bool
    {
        // "Two dead" and "three dead", or two results of a match, are not the same news.
        if (min(\count($this->title), \count($other->title)) < self::MINIMUM_WORDS || $this->numbers !== $other->numbers
            || abs($this->publishedAt->getTimestamp() - $other->publishedAt->getTimestamp()) > self::SAME_TIME) {
            return false;
        }

        return 2 * \count(array_intersect_key($this->title, $other->title)) >= self::SAME_TITLE * (\count($this->title) + \count($other->title));
    }

    private function hasTextOf(self $other): bool
    {
        $shorter = min(\count($this->phrases), \count($other->phrases));

        return $shorter >= self::MINIMUM_PHRASES
            && \count(array_intersect_key($this->phrases, $other->phrases)) >= self::SAME_TEXT * $shorter;
    }

    /**
     * @return list<string>
     */
    private static function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        return $matches[0];
    }
}
