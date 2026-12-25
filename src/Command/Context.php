<?php

declare(strict_types=1);

namespace Campanella\Command;

final readonly class Context
{
    public function __construct(
        public Actor $actor,
        public ChangeRecorder $changes,
    ) {}
}
