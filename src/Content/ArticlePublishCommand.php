<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ArticlePublishCommand implements Command
{
    public function __construct(private Articles $articles, private ContentAddresses $addresses) {}

    public function definition(): Definition
    {
        return new Definition('article.publish', 'article publish {slug}', 'Shows the newest revision of an article, or the given one, to visitors', 'content.publish', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('revision', ParameterType::Integer, 'Number of the revision, the newest by default', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $revision = $this->articles->revision($article, $arguments->optionalInteger('revision') ?? $article->latestRevision);
        if ($revision->number === $article->publishedRevision) {
            return new Outcome(\sprintf('Visitors already see revision %d of "%s".', $revision->number, $article->slug));
        }
        if ($revision->lead === '' && trim($revision->body) === '') {
            throw new CommandError(\sprintf('The article is empty. Give it a lead or a body: article set %s body=<text>', $article->slug));
        }

        // A correction does not move the article to the top of the news again.
        $context->changes->put(Articles::TABLE, ['id' => $article->id], [
            'published_revision' => $revision->number,
            'published_at' => $article->publishedAt ?? gmdate('Y-m-d H:i:s'),
        ]);
        $path = $this->addresses->pattern(ContentQuery::Article)?->fill(['slug' => $article->slug]);

        return new Outcome(\sprintf('Revision %d of "%s" is published. ', $revision->number, $article->slug) . (
            $path === null
                ? 'No address shows articles yet. Try: route bind /news/{slug} show=article'
                : \sprintf('Its address is %s', $path)
        ));
    }
}
