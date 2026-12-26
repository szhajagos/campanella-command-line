<?php

declare(strict_types=1);

namespace Campanella\Chart;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\News\Link;

/**
 * What "chart create" and "chart set" have in common.
 */
final class ChartOptions
{
    private const int MAXIMUM_TITLE_LENGTH = 160;
    private const int MAXIMUM_DATA_LENGTH = 20_000;

    /**
     * @return list<Parameter>
     */
    public static function parameters(bool $new): array
    {
        return [
            new Parameter('title', ParameterType::Text, 'What the chart shows, best as a statement', $new),
            new Parameter('data', ParameterType::Text, 'One "label: value" in each line. line: "2026-11: 2.2" with years, quarters (2026-Q3), months or days; bar: "November: 263"; dots: "Filled: 12", up to 100 together; timeline: "2026-12-15: what happened"; figures: "5.5%: what it means"', $new),
            new Parameter('source', ParameterType::Text, 'Where the data comes from: a name, a web address, or both, such as "KSH https://www.ksh.hu/prices"', $new),
            new Parameter('subtitle', ParameterType::Text, 'What was measured and in what', false),
            new Parameter('unit', ParameterType::Text, 'Stands after the numbers of a line or bar, such as % or Ft', false),
            new Parameter('highlight', ParameterType::Text, 'Label of the bar that matters; the others become grey', false),
        ];
    }

    /**
     * @return array<string, string> only what was given, by column
     */
    public static function given(Arguments $arguments): array
    {
        $values = [];
        foreach (['title' => self::MAXIMUM_TITLE_LENGTH, 'subtitle' => self::MAXIMUM_TITLE_LENGTH, 'unit' => 16, 'highlight' => 60] as $name => $length) {
            $text = $arguments->optionalText($name);
            if ($text !== null) {
                $values[$name] = trim((string) preg_replace('/\s+/u', ' ', $text));
                if (mb_strlen($values[$name]) > $length) {
                    throw new CommandError(\sprintf('The %s can be at most %d characters long.', $name, $length));
                }
            }
        }
        if (($values['title'] ?? null) === '') {
            throw new CommandError('A chart needs a title.');
        }

        $data = $arguments->optionalText('data');
        if ($data !== null) {
            if (mb_strlen($data) > self::MAXIMUM_DATA_LENGTH) {
                throw new CommandError(\sprintf('The data can be at most %d characters long.', self::MAXIMUM_DATA_LENGTH));
            }
            $values['data'] = trim($data);
        }

        $source = $arguments->optionalText('source');

        return $source === null ? $values : [...$values, ...self::source($source)];
    }

    /**
     * Makes sure that the options fit together.
     */
    public static function check(Chart $chart): void
    {
        $hasNumbers = $chart->type === ChartType::Line || $chart->type === ChartType::Bar;
        if ($chart->unit !== '' && !$hasNumbers) {
            throw new CommandError(\sprintf('A chart of type %s has no "unit".', $chart->type->value));
        }
        if ($chart->highlight === '') {
            return;
        }
        if ($chart->type !== ChartType::Bar) {
            throw new CommandError(\sprintf('A chart of type %s has no "highlight".', $chart->type->value));
        }
        if (!\in_array($chart->highlight, array_column($chart->points, 'label'), true)) {
            throw new CommandError(\sprintf('No line of the data has the label "%s".', $chart->highlight));
        }
    }

    /**
     * @return array{source: string, link: string}
     */
    private static function source(string $text): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $last = $words === [] ? '' : $words[\count($words) - 1];
        $link = Link::resolve($last);
        if ($link !== null) {
            array_pop($words);
        }
        $name = implode(' ', $words);
        if ($name === '' && $link !== null) {
            $name = (string) preg_replace('/^www\./', '', Link::host($link));
        }
        if ($name === '' || mb_strlen($name) > self::MAXIMUM_TITLE_LENGTH) {
            throw new CommandError(\sprintf('The source is a name of at most %d characters, a web address, or both.', self::MAXIMUM_TITLE_LENGTH));
        }

        return ['source' => $name, 'link' => $link ?? ''];
    }
}
