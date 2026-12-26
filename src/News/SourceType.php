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

    public function isFetched(): bool
    {
        return $this === self::Feed || $this === self::Json;
    }
}
