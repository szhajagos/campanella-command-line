<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\CommandError;

/**
 * Which news a list shows.
 */
enum ReportStatus: string
{
    case New = 'new';
    case Used = 'used';
    case Dismissed = 'dismissed';
    case Duplicate = 'duplicate';
    case All = 'all';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no status named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    /**
     * The same order as in Report::status().
     */
    public function condition(): string
    {
        return match ($this) {
            self::New => 'a.id IS NULL AND s.dismissed = 0 AND o.id IS NULL',
            self::Used => 'a.id IS NOT NULL',
            self::Dismissed => 'a.id IS NULL AND s.dismissed = 1',
            self::Duplicate => 'a.id IS NULL AND s.dismissed = 0 AND o.id IS NOT NULL',
            self::All => '1 = 1',
        };
    }
}
