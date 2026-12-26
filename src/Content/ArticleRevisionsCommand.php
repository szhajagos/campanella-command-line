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

final readonly class ArticleRevisionsCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.revisions', 'article revisions {slug}', 'Lists the revisions of an article, newest first', 'content.read', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->get($arguments->text('slug'));

        return new Outcome('', array_map(static fn(array $revision): array => [
            'revision' => $revision['number'],
            'title' => $revision['title'],
            'author' => $revision['author'],
            'ai' => $revision['ai'],
            'created_utc' => $revision['created_at'],
            'published' => $revision['number'] === $article->publishedRevision ? 'yes' : '',
        ], $this->articles->revisions($article)));
    }
}
