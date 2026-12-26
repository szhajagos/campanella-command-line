<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\CommandError;

/**
 * Says where the parts of a news item are in JSON, such as "items=data.articles title=headline".
 *
 * "link" can also be an address: with {parts} that come from the item, or on a web page with "*" for the rest.
 */
final class Fields
{
    /** Where to look if nothing is said. "items" is the list itself. */
    public const array USUAL = [
        'items' => ['items', 'articles', 'results', 'news', 'data', 'entries', 'posts'],
        'id' => ['id', 'guid', 'uuid'],
        'title' => ['title', 'headline', 'name'],
        'link' => ['url', 'link', 'external_url', 'web_url'],
        'text' => ['content_html', 'content_text', 'text', 'content', 'body', 'description', 'summary'],
        'time' => ['date_published', 'published_at', 'publishedAt', 'published', 'pubDate', 'date', 'time', 'created_at'],
    ];

    /**
     * @return array<string, string>
     *
     * @throws CommandError
     */
    public static function parse(string $text): array
    {
        $fields = [];
        foreach (preg_split('/\s+/', $text, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (preg_match('/^([a-z]+)=([\w-]+(?:\.[\w-]+)*|(?<=link=)(?:\/|https?:\/\/)\S*)$/Du', $word, $match) !== 1 || !isset(self::USUAL[$match[1]])) {
                throw new CommandError(\sprintf(
                    'The fields look like "items=data.articles title=headline". "%s" does not fit. Parts: %s.',
                    $word,
                    implode(', ', array_keys(self::USUAL)),
                ));
            }
            $fields[$match[1]] = $match[2];
        }

        return $fields;
    }
}
