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

final readonly class ArticleCreateCommand implements Command
{
    public function __construct(private Articles $articles) {}

    public function definition(): Definition
    {
        return new Definition('article.create', 'article create {slug}', 'Creates an article as a draft', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article in its address; made from the title if missing', required: false),
            new Parameter('title', ParameterType::Text, 'Title of the article'),
            new Parameter('lead', ParameterType::Text, 'Short summary, shown in lists and above the text', required: false),
            new Parameter('body', ParameterType::Text, 'The full text', required: false),
            new Parameter('format', ParameterType::Name, 'Format of the body: text (default) or html', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $text = ArticleText::given($arguments);
        $given = $arguments->optionalText('slug');
        $slug = $given === null ? Slug::fromTitle($text['title'], $this->articles) : Slug::check($given);
        if ($context->changes->exists(Articles::TABLE, ['slug' => $slug])) {
            throw new CommandError(\sprintf('There is already an article named "%s".', $slug));
        }

        $id = $context->changes->createWithId(Articles::TABLE, ['slug' => $slug, 'latest_revision' => 1]);
        RevisionWriter::insert($id, 1, [...['lead_text' => '', 'body' => '', 'format' => TextFormat::Text->value], ...$text], $context);

        return new Outcome(\sprintf('The article "%s" is created as a draft. To show it to visitors: article publish %1$s', $slug));
    }
}
