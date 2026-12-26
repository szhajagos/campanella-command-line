<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\AccessDenied;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\News\Link;
use Campanella\News\Reports;

/**
 * Turns the "sources" of an article command into the sources that readers see.
 */
final readonly class Origins
{
    private const int MAXIMUM = 30;

    public function __construct(private Reports $reports) {}

    /**
     * @param string       $text     numbers of news and web addresses, separated by spaces
     * @param list<Origin> $previous those of the revision before; they keep their names
     *
     * @return list<Origin>
     */
    public function parse(string $text, Context $context, array $previous = []): array
    {
        $origins = [];
        foreach (preg_split('/[\s,]+/', $text, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $origins[$word] ??= ctype_digit($word) ? $this->fromNews($word, $context) : self::fromLink($word, $previous);
        }

        return \count($origins) <= self::MAXIMUM
            ? array_values($origins)
            : throw new CommandError(\sprintf('An article can have at most %d sources.', self::MAXIMUM));
    }

    /**
     * Notes at the news which article uses it, so that nobody writes about it again.
     *
     * @param list<Origin> $origins
     */
    public function use(array $origins, int $articleId, Context $context): void
    {
        foreach ($origins as $origin) {
            // Old news may be gone; the article keeps what it needs.
            if ($origin->news !== null && $context->changes->exists(Reports::STATE_TABLE, ['news_id' => $origin->news])) {
                $context->changes->put(Reports::STATE_TABLE, ['news_id' => $origin->news], ['article_id' => $articleId]);
            }
        }
    }

    private function fromNews(string $number, Context $context): Origin
    {
        if (!$context->actor->can('news.read')) {
            throw AccessDenied::missing('news.read');
        }
        $report = $this->reports->getLocked(Reports::numbers($number)[0], $context->changes);

        return new Origin($report->sourceTitle, $report->title, $report->link, $report->id);
    }

    /**
     * @param list<Origin> $previous
     */
    private static function fromLink(string $word, array $previous): Origin
    {
        $link = Link::resolve($word) ?? throw new CommandError(\sprintf(
            '"%s" is neither a number from the news list nor a web address. Example: sources="12 13 https://example.com/news"',
            $word,
        ));

        return array_find($previous, static fn(Origin $origin): bool => $origin->link === $link)
            ?? new Origin((string) preg_replace('/^www\./', '', Link::host($link)), '', $link);
    }
}
