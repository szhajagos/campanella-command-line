<?php

declare(strict_types=1);

namespace Campanella\Content;

use Campanella\Command\CommandError;

enum TextFormat: string
{
    /** Plain text; an empty line starts a new paragraph. */
    case Text = 'text';

    /** HTML; unsafe parts such as scripts are removed when it is shown. */
    case Html = 'html';

    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw new CommandError(\sprintf(
            'There is no format named "%s". Available: %s.',
            $name,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }
}
