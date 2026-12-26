<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\Actor;
use Campanella\Command\CommandError;

/**
 * How much of a text was made by an AI. Visitors see it at the article.
 */
enum AiShare: string
{
    case None = 'none';
    /** A person wrote it with the help of an AI, or the other way round. */
    case Assisted = 'assisted';
    case Generated = 'generated';

    /**
     * People decide for themselves. An AI user cannot say less than what is true.
     *
     * @param string|null $given    what the command says
     * @param self|null   $previous of the revision that is changed; null for a new article
     */
    public static function decide(Actor $actor, ?string $given, ?self $previous = null): self
    {
        $least = match (true) {
            !$actor->isAi => null,
            $previous === null => self::Generated,
            $previous === self::None => self::Assisted,
            default => $previous,
        };
        if ($given === null) {
            return $least ?? $previous ?? self::None;
        }

        $share = self::tryFrom($given) ?? throw new CommandError(\sprintf(
            'The share of the AI is one of these: %s.',
            implode(', ', array_column(self::cases(), 'value')),
        ));
        if ($least !== null && $share->rank() < $least->rank()) {
            throw new CommandError(\sprintf('An AI user cannot call this text ai=%s. Leave it out, or ask a person to change it.', $share->value));
        }

        return $share;
    }

    private function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
