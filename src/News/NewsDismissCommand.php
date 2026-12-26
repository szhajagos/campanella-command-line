<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class NewsDismissCommand implements Command
{
    public function __construct(private Reports $reports) {}

    public function definition(): Definition
    {
        return new Definition('news.dismiss', 'news dismiss {news}', 'Puts news aside that needs no article', 'news.manage', [
            new Parameter('news', ParameterType::Text, 'Numbers from the news list, such as "12 13"'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $numbers = Reports::numbers($arguments->text('news'));
        foreach ($numbers as $number) {
            $report = $this->reports->getLocked($number, $context->changes);
            $context->changes->put(Reports::STATE_TABLE, ['news_id' => $report->id], ['dismissed' => 1]);
        }

        return new Outcome(\sprintf('%d news %s put aside.', \count($numbers), \count($numbers) === 1 ? 'item is' : 'items are'));
    }
}
