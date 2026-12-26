<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

/**
 * The options that "ai create" and "ai set" share.
 */
final class AiOptions
{
    private const int MAXIMUM_LIMIT = 1000;

    /**
     * @return list<Parameter>
     */
    public static function parameters(): array
    {
        return [
            new Parameter('mode', ParameterType::Name, 'suggest: every change waits for approval; limited: changes run at once up to the limit; full: changes run at once', required: false),
            new Parameter('limit', ParameterType::Integer, \sprintf('Changes per hour in the limited mode: 1 to %d', self::MAXIMUM_LIMIT), required: false),
        ];
    }

    /**
     * @return array{ai_mode?: string, ai_limit?: int} only what was given
     */
    public static function given(Arguments $arguments): array
    {
        $values = [];
        $mode = $arguments->optionalText('mode');
        if ($mode !== null) {
            $values['ai_mode'] = AiMode::fromName($mode)->value;
        }
        $limit = $arguments->optionalInteger('limit');
        if ($limit !== null) {
            if ($limit < 1 || $limit > self::MAXIMUM_LIMIT) {
                throw new CommandError(\sprintf('The limit must be between 1 and %d.', self::MAXIMUM_LIMIT));
            }
            $values['ai_limit'] = $limit;
        }

        return $values;
    }
}
