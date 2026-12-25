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

final readonly class ArticleUnpublishCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.unpublish', 'article unpublish {slug}', 'Hides an article from visitors', 'content.publish', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        if ($article->publishedRevision === null) {
            throw new CommandError(\sprintf('The article "%s" is not published.', $article->slug));
        }
        $context->changes->put(Articles::TABLE, ['id' => $article->id], ['published_revision' => null, 'published_at' => null]);

        return new Outcome(\sprintf('The article "%s" is a draft again.', $article->slug));
    }
}
