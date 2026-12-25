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

final readonly class TagRemoveCommand implements Command
{
    public function __construct(private Tags $tags) {}

    public function definition(): Definition
    {
        return new Definition('tag.remove', 'tag remove {slug}', 'Removes a tag, from its articles too', 'tag.manage', [
            new Parameter('slug', ParameterType::Text, 'The tag, see tag list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $tag = $this->tags->get($arguments->text('slug'));
        $articles = $this->tags->articlesWith($tag->slug);
        foreach ($articles as $id) {
            $context->changes->delete(Tags::ARTICLE_TABLE, ['article_id' => $id, 'tag' => $tag->slug]);
        }
        $context->changes->delete(Tags::TABLE, ['slug' => $tag->slug]);

        return new Outcome(\sprintf('The tag "%s" is removed, also from %d article(s).', $tag->slug, \count($articles)));
    }
}
