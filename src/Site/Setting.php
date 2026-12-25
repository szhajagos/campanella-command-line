<?php

declare(strict_types=1);

namespace Campanella\Site;

use Campanella\Command\CommandError;

/**
 * Settings of the site that can be changed with commands.
 */
enum Setting: string
{
    case SiteName = 'site.name';
    case SiteSlogan = 'site.slogan';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no setting named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    public function default(): string
    {
        return match ($this) {
            self::SiteName => 'Campanella command-line',
            self::SiteSlogan => '',
        };
    }
}
