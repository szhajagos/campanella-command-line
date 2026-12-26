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
    case SiteTimezone = 'site.timezone';
    case SiteDateFormat = 'site.date-format';
    /** Days until news from the sources is removed. */
    case NewsKeepDays = 'news.keep-days';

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
            self::SiteTimezone => 'UTC',
            self::SiteDateFormat => 'Y-m-d H:i',
            self::NewsKeepDays => '60',
        };
    }

    public function check(string $value): string
    {
        if ($this === self::SiteLanguage && preg_match('/^[a-z]{2,3}(-[A-Z]{2})?$/D', $value) !== 1) {
            throw new CommandError('The language is a code such as en, hu or en-GB.');
        }

        if ($this === self::SiteTimezone && !\in_array($value, \DateTimeZone::listIdentifiers(), true)) {
            throw new CommandError('The time zone is a name such as Europe/Budapest or UTC.');
        }
        if ($this === self::SiteDateFormat && trim($value) === '') {
            throw new CommandError('The date format consists of the letters of PHP, such as "Y. m. d. H:i".');
        }

        if ($this === self::NewsKeepDays && (preg_match('/^[1-9]\d{0,3}$/D', $value) !== 1 || (int) $value < 7)) {
            throw new CommandError('News is kept for 7 to 9999 days.');
        }

        return $value;
    }
}
