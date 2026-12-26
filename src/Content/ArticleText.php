<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Layout\BlockContent;

/**
 * Checks the parts of an article that "article create" and "article set" have in common.
 */
final class ArticleText
{
    private const int MAXIMUM_TITLE_LENGTH = 255;
    private const int MAXIMUM_LEAD_LENGTH = 2000;

    /**
     * @return array<string, string> only the parts that were given, by column
     */
    public static function given(Arguments $arguments): array
    {
        $values = [];

        $title = $arguments->optionalText('title');
        if ($title !== null) {
            $title = trim((string) preg_replace('/\s+/u', ' ', $title));
            if ($title === '' || mb_strlen($title) > self::MAXIMUM_TITLE_LENGTH) {
                throw new CommandError(\sprintf('The title must be 1 to %d characters long.', self::MAXIMUM_TITLE_LENGTH));
            }
            $values['title'] = $title;
        }

        $lead = $arguments->optionalText('lead');
        if ($lead !== null) {
            if (mb_strlen($lead) > self::MAXIMUM_LEAD_LENGTH) {
                throw new CommandError(\sprintf('The lead can be at most %d characters long.', self::MAXIMUM_LEAD_LENGTH));
            }
            $values['lead_text'] = trim($lead);
        }

        $body = $arguments->optionalText('body');
        if ($body !== null) {
            $values['body'] = BlockContent::check($body);
        }

        $format = $arguments->optionalText('format');
        if ($format !== null) {
            $values['format'] = TextFormat::fromName($format)->value;
        }

        return $values;
    }

    /**
     * @param list<Origin> $origins
     *
     * @return array{sources: string, ai: string} by column
     */
    public static function origin(array $origins, AiShare $ai): array
    {
        return ['sources' => json_encode($origins, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), 'ai' => $ai->value];
    }
}
