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

final readonly class ArticleSetCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.set', 'article set {slug}', 'Changes an article by adding a revision; visitors see it after the next publish', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('title', ParameterType::Text, 'Title of the article', required: false),
            new Parameter('lead', ParameterType::Text, 'Short summary, shown in lists and above the text', required: false),
            new Parameter('body', ParameterType::Text, 'The full text', required: false),
            new Parameter('format', ParameterType::Name, 'Format of the body: text (default) or html', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $text = ArticleText::given($arguments);
        if ($text === []) {
            throw new CommandError('Give at least one of title, lead, body and format.');
        }
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $latest = $this->articles->revision($article, $article->latestRevision)->text();
        if ([...$latest, ...$text] === $latest) {
            return new Outcome(\sprintf('The article "%s" already says this.', $article->slug));
        }

        return new Outcome(RevisionWriter::message($article, RevisionWriter::add($article, [...$latest, ...$text], $context)));
    }
}
