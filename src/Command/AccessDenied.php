<?php

declare(strict_types=1);

namespace Campanella\Command;

final class AccessDenied extends CommandError
{
    public static function missing(string $permission): self
    {
        return new self(\sprintf('This needs the "%s" permission.', $permission));
    }
}
