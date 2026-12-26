<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class NewsMergeCommand implements Command
{
    public function __construct(private Reports $reports) {}

    public function definition(): Definition
    {
        return new Definition('news.merge', 'news merge {news} {original}', 'Marks news as telling the same as another item', 'news.manage', [
            new Parameter('news', ParameterType::Text, 'Numbers from the news list, such as "12 13"'),
            new Parameter('original', ParameterType::Integer, 'Number of the item that stays in the list'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $original = $this->reports->getLocked($arguments->integer('original'), $context->changes);
        if ($original->duplicateOf !== null) {
            throw new CommandError(\sprintf('News %d is a duplicate itself. Give number %d instead.', $original->id, $original->duplicateOf));
        }
        $numbers = Reports::numbers($arguments->text('news'));
        foreach ($numbers as $number) {
            $report = $this->reports->getLocked($number, $context->changes);
            if ($report->id === $original->id) {
                throw new CommandError('A news item cannot be a duplicate of itself.');
            }
            // Those that pointed to this one go along.
            $moved = [$report, ...array_filter($this->reports->same($report), static fn(Report $other): bool => $other->duplicateOf === $report->id)];
            foreach ($moved as $other) {
                $context->changes->put(Reports::STATE_TABLE, ['news_id' => $other->id], ['duplicate_of' => $original->id]);
            }
        }

        return new Outcome(\sprintf('%s now a duplicate of %d.', \count($numbers) === 1 ? 'It is' : 'They are', $original->id));
    }
}
