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

final readonly class ArticleShowCommand implements Command
{
    public function __construct(private Articles $articles, private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('article.show', 'article show {slug}', 'Shows the newest revision of an article, or the given one', 'content.read', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('revision', ParameterType::Integer, 'Number of the revision', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->get($arguments->text('slug'));
        $revision = $this->articles->revision($article, $arguments->optionalInteger('revision') ?? $article->latestRevision);

        return new Outcome(
            implode("\n\n", array_filter([$revision->title, $revision->lead, $revision->body], static fn(string $part): bool => $part !== '')),
            [[
                'article' => $article->slug,
                'status' => $article->status(),
                'published_utc' => $article->publishedAt ?? '',
                'tags' => implode(', ', array_column($this->tags->ofArticle($article->id), 'slug')),
                'revision' => $revision->number,
                'format' => $revision->format->value,
                'ai' => $revision->ai->value,
                'sources' => implode(', ', array_map(static fn(Origin $origin): string => $origin->describe(), $revision->origins)),
                'charts' => $revision->charts,
                'author' => $revision->author,
                'created_utc' => $revision->createdAt,
            ]],
        );
    }
}
