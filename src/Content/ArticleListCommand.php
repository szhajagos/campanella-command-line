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

final readonly class ArticleListCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.list', 'article list', 'Lists the articles, newest first', 'content.read', [
            new Parameter('limit', ParameterType::Integer, 'How many to list: 1 to 200, 20 by default', required: false),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $limit = $arguments->optionalInteger('limit') ?? 20;
        if ($limit < 1 || $limit > 200) {
            throw new CommandError('The limit must be between 1 and 200.');
        }
        $rows = [];
        foreach ($this->articles->newest($limit) as [$article, $revision]) {
            $rows[] = [
                'article' => $article->slug,
                'title' => $revision->title,
                'status' => $article->status(),
                'published_utc' => $article->publishedAt ?? '',
            ];
        }

        return new Outcome($rows === [] ? 'There are no articles yet. Try: article create title="First news"' : '', $rows);
    }
}
