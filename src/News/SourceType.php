<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\CommandError;

/**
 * How the news of a source gets here.
 */
enum SourceType: string
{
    /** RSS or Atom, fetched regularly. */
    case Feed = 'feed';
    /** The JSON answer of an API, fetched regularly. */
    case Json = 'json';
    /** An ordinary web page with a list of news, visited regularly. */
    case Page = 'page';
    /** Letters that the mail server hands over. */
    case Mail = 'mail';
    /** Another system sends the news to /hooks/<source>. */
    case Webhook = 'webhook';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no type named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    /**
     * How often it is fetched if nobody says otherwise. A page is much longer than a feed.
     */
    public function usualMinutes(): int
    {
        return $this === self::Page ? 60 : 30;
    }

    public function isFetched(): bool
    {
        return \in_array($this, [self::Feed, self::Json, self::Page], true);
    }
}
