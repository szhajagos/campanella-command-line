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
    public function __construct(private Articles $articles, private Origins $origins) {}

    public function definition(): Definition
    {
        return new Definition('article.set', 'article set {slug}', 'Changes an article by adding a revision; visitors see it after the next publish', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article, see article list'),
            new Parameter('title', ParameterType::Text, 'Title of the article', required: false),
            new Parameter('lead', ParameterType::Text, 'Short summary, shown in lists and above the text', required: false),
            new Parameter('body', ParameterType::Text, 'The full text', required: false),
            new Parameter('format', ParameterType::Name, 'Format of the body: text (default) or html', required: false),
            new Parameter('sources', ParameterType::Text, 'Replaces what it is based on: numbers from the news list and web addresses, such as "12 13 https://example.com/news"', required: false),
            new Parameter('ai', ParameterType::Name, 'Share of an AI in the text, which visitors see: none, assisted or generated; raised by itself for AI users', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $text = ArticleText::given($arguments);
        $sources = $arguments->optionalText('sources');
        $share = $arguments->optionalText('ai');
        if ($text === [] && $sources === null && $share === null) {
            throw new CommandError('Give at least one of title, lead, body, format, sources and ai.');
        }
        $article = $this->articles->getLocked($arguments->text('slug'), $context->changes);
        $latest = $this->articles->revision($article, $article->latestRevision);
        $origins = $sources === null ? $latest->origins : $this->origins->parse($sources, $context, $latest->origins);
        // Only new words change the share of the AI, not a new source.
        $isRewritten = [...$latest->text(), ...$text] !== $latest->text();
        $ai = $isRewritten || $share !== null ? AiShare::decide($context->actor, $share, $latest->ai) : $latest->ai;
        $text = [...$latest->text(), ...$text, ...ArticleText::origin($origins, $ai)];
        if ($text === $latest->text()) {
            return new Outcome(\sprintf('The article "%s" already says this.', $article->slug));
        }
        $this->origins->use($origins, $article->id, $context);

        return new Outcome(RevisionWriter::message($article, RevisionWriter::add($article, $text, $context)));
    }
}
