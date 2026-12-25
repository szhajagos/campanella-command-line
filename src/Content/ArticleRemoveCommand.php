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

final readonly class ArticleRemoveCommand implements Command
{
    public function __construct(private Articles $articles, private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('article.remove', 'article remove {slug}', 'Removes a draft with all its revisions', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        if ($article->publishedRevision !== null) {
            throw new CommandError(\sprintf('The article "%s" is published. Hide it first: article unpublish %1$s', $article->slug));
        }
        foreach ($this->tags->ofArticle($article->id) as $tag) {
            $context->changes->delete(Tags::ARTICLE_TABLE, ['article_id' => $article->id, 'tag' => $tag->slug]);
        }
        foreach ($this->articles->revisions($article) as $revision) {
            $context->changes->delete(Articles::REVISION_TABLE, ['id' => $revision['id']]);
        }
        $context->changes->delete(Articles::TABLE, ['id' => $article->id]);

        return new Outcome(\sprintf('The article "%s" is removed.', $article->slug));
    }
}
