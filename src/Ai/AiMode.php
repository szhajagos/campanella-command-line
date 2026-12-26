<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Command\CommandError;

/**
 * How freely an AI user acts within its permissions.
 */
enum AiMode: string
{
    /** Every change waits for the approval of a person. */
    case Suggest = 'suggest';
    /** Changes run at once up to an hourly limit; the rest waits for approval. */
    case Limited = 'limited';
    /** Changes run at once. */
    case Full = 'full';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no mode named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    public function describe(int $limit): string
    {
        return match ($this) {
            self::Suggest => 'every change waits for approval',
            self::Limited => \sprintf('up to %d changes per hour run at once, the rest waits for approval', $limit),
            self::Full => 'changes run at once',
        };
    }
}
