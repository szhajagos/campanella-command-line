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

final readonly class ArticleUntagCommand implements Command
{
    public function __construct(private Articles $articles, private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('article.untag', 'article untag {slug} {tag}', 'Takes a tag off an article; visitors see it at once', 'tag.manage', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('tag', ParameterType::Text, 'The tag, see tag list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $tag = $this->tags->get($arguments->text('tag'));
        $key = ['article_id' => $article->id, 'tag' => $tag->slug];
        if (!$context->changes->exists(Tags::ARTICLE_TABLE, $key)) {
            throw new CommandError(\sprintf('The article "%s" does not have the tag "%s".', $article->slug, $tag->slug));
        }
        $context->changes->delete(Tags::ARTICLE_TABLE, $key);

        return new Outcome(\sprintf('The article "%s" no longer has the tag "%s".', $article->slug, $tag->slug));
    }
}
