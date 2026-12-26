<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Context;

/**
 * Adds the next revision to an article. Visitors keep seeing the published one.
 */
final class RevisionWriter
{
    /**
     * @param array<string, string> $text title, lead_text, body, format, sources, ai and charts
     */
    public static function add(Article $article, array $text, Context $context): int
    {
        $number = $article->latestRevision + 1;
        self::insert($article->id, $number, $text, $context);
        $context->changes->put(Articles::TABLE, ['id' => $article->id], ['latest_revision' => $number]);

        return $number;
    }

    /**
     * @param array<string, string> $text title, lead_text, body, format, sources, ai and charts
     */
    public static function insert(int $articleId, int $number, array $text, Context $context): void
    {
        $context->changes->createWithId(Articles::REVISION_TABLE, [
            'article_id' => $articleId,
            'number' => $number,
            ...$text,
            'author' => $context->actor->name,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * What the user should know after a revision was added.
     */
    public static function message(Article $article, int $number): string
    {
        return \sprintf('Revision %d of "%s" is saved. ', $number, $article->slug) . (
            $article->publishedRevision === null
                ? 'It is a draft.'
                : \sprintf('Visitors still see revision %d. To show the new one: article publish %s', $article->publishedRevision, $article->slug)
        );
    }
}
