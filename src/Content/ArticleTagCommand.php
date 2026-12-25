<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class ArticleTagCommand implements Command
{
    public function __construct(private Articles $articles, private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('article.tag', 'article tag {slug} {tag}', 'Puts a tag on an article; visitors see it at once', 'tag.manage', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('tag', ParameterType::Text, 'The tag, see tag list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $tag = $this->tags->get($arguments->text('tag'));
        $key = ['article_id' => $article->id, 'tag' => $tag->slug];
        if ($context->changes->exists(Tags::ARTICLE_TABLE, $key)) {
            return new Outcome(\sprintf('The article "%s" already has the tag "%s".', $article->slug, $tag->slug));
        }
        $context->changes->create(Tags::ARTICLE_TABLE, $key, []);

        return new Outcome(\sprintf('The article "%s" now has the tag "%s".', $article->slug, $tag->slug));
    }
}
