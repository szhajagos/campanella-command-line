<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\CommandError;

final class BlockContent
{
    public const int MAXIMUM_LENGTH = 200_000;

    public static function check(string $content): string
    {
        return mb_strlen($content) <= self::MAXIMUM_LENGTH
            ? $content
            : throw new CommandError(\sprintf('The content can be at most %d characters long.', self::MAXIMUM_LENGTH));
    }
}
