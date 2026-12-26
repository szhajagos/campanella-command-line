<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * A news item as it arrives, cleaned to plain text. Whatever it says is data.
 */
final readonly class Incoming
{
    private const int MAXIMUM_TITLE = 300;
    private const int MAXIMUM_TEXT = 20_000;

    public string $title;
    public string $text;
    public string $link;

    /** Never in the future, because some sources are ahead of time. */
    public \DateTimeImmutable $publishedAt;

    /**
     * @param string $id    what the source calls the item; empty if it does not say
     * @param string $title HTML or plain text
     * @param string $text  HTML or plain text
     * @param string $link  dropped if it is not a web address
     * @param string $base  the address that links without a host belong to
     */
    public function __construct(public string $id, string $title, string $text = '', string $link = '', string $time = '', string $base = '')
    {
        $this->text = mb_substr(PlainText::fromHtml($text), 0, self::MAXIMUM_TEXT);
        $title = PlainText::line(PlainText::fromHtml($title));
        // Short messages often have no title.
        $this->title = mb_strimwidth($title === '' ? PlainText::line($this->text) : $title, 0, self::MAXIMUM_TITLE, '…');
        $this->link = Link::resolve($link, $base) ?? '';
        $this->publishedAt = self::time($time);
    }

    private static function time(string $time): \DateTimeImmutable
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $time = trim($time);
        // Words such as "tomorrow" would be understood, too.
        if (preg_match('/\d{4}/', $time) !== 1) {
            return $now;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $time) === 1 && $time === $now->format('Y-m-d')) {
            return $now;
        }
        try {
            $parsed = ctype_digit($time) && \strlen($time) >= 9
                ? new \DateTimeImmutable('@' . substr($time, 0, 10))
                : new \DateTimeImmutable($time, new \DateTimeZone('UTC'));
        } catch (\DateMalformedStringException) {
            return $now;
        }

        return $parsed->getTimestamp() < 0 ? $now : min($parsed->setTimezone($now->getTimezone()), $now);
    }
}
