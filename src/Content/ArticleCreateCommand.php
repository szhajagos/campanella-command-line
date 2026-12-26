<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Chart\Charts;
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
    public function __construct(private Articles $articles, private Origins $origins, private Charts $charts) {}

    public function definition(): Definition
    {
        return new Definition('article.create', 'article create {slug}', 'Creates an article as a draft', 'content.write', [
            new Parameter('slug', ParameterType::Text, 'Name of the article in its address; made from the title if missing', required: false),
            new Parameter('title', ParameterType::Text, 'Title of the article'),
            new Parameter('lead', ParameterType::Text, 'Short summary, shown in lists and above the text', required: false),
            new Parameter('body', ParameterType::Text, 'The full text', required: false),
            new Parameter('format', ParameterType::Name, 'Format of the body: text (default) or html', required: false),
            new Parameter('sources', ParameterType::Text, 'What it is based on: numbers from the news list and web addresses, such as "12 13 https://example.com/news"', required: false),
            new Parameter('charts', ParameterType::Text, 'Names of charts, such as "inflation base-rate": the first one stands above the text and in lists, the others below the text', required: false),
            new Parameter('ai', ParameterType::Name, 'Share of an AI in the text, which visitors see: none, assisted or generated; set by itself for AI users', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $text = ArticleText::given($arguments, $this->charts);
        $given = $arguments->optionalText('slug');
        $slug = $given === null ? Slug::fromTitle($text['title'], $this->articles) : Slug::check($given);
        if ($context->changes->exists(Articles::TABLE, ['slug' => $slug])) {
            throw new CommandError(\sprintf('There is already an article named "%s".', $slug));
        }

        $origins = $this->origins->parse($arguments->optionalText('sources') ?? '', $context);
        $ai = AiShare::decide($context->actor, $arguments->optionalText('ai'));
        $id = $context->changes->createWithId(Articles::TABLE, ['slug' => $slug, 'latest_revision' => 1]);
        RevisionWriter::insert($id, 1, [...['lead_text' => '', 'body' => '', 'format' => TextFormat::Text->value, 'charts' => ''], ...$text, ...ArticleText::origin($origins, $ai)], $context);
        $this->origins->use($origins, $id, $context);

        return new Outcome(\sprintf('The article "%s" is created as a draft. To show it to visitors: article publish %1$s', $slug));
    }
}
