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

final readonly class ArticleRestoreCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.restore', 'article restore {slug} {revision}', 'Brings back an earlier revision as the newest one', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('revision', ParameterType::Integer, 'Number of the revision, see article revisions'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $earlier = $this->articles->revision($article, $arguments->integer('revision'));
        if ($earlier->number === $article->latestRevision) {
            throw new CommandError(\sprintf('Revision %d is the newest one already.', $earlier->number));
        }

        return new Outcome(RevisionWriter::message($article, RevisionWriter::add($article, $earlier->text(), $context)));
    }
}
