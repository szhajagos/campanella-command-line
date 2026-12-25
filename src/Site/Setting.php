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
    case SiteLanguage = 'site.language';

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
            self::SiteLanguage => 'en',
        };
    }

    public function check(string $value): string
    {
        if ($this === self::SiteLanguage && preg_match('/^[a-z]{2,3}(-[A-Z]{2})?$/D', $value) !== 1) {
            throw new CommandError('The language is a code such as en, hu or en-GB.');
        }

        return $value;
    }
}
