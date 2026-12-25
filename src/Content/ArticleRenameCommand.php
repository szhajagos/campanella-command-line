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

final readonly class ArticleRenameCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.rename', 'article rename {slug} {new-slug}', 'Changes the name of an article, and so its address', 'content.publish', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('new-slug', ParameterType::Text, 'The new name'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $slug = Slug::check($arguments->text('new-slug'));
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        if ($this->articles->exists($slug)) {
            throw new CommandError(\sprintf('There is already an article named "%s".', $slug));
        }
        $context->changes->put(Articles::TABLE, ['id' => $article->id], ['slug' => $slug]);

        return new Outcome(\sprintf('The article "%s" is now named "%s". Links to its old address no longer work.', $article->slug, $slug));
    }
}
