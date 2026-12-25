<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Who sent the command and what they may do.
 */
final readonly class Actor
{
    /**
     * @param list<string>|null $permissions null means every permission
     */
    public function __construct(
        public string $name,
        public string $source,
        private ?array $permissions,
    ) {}

    /**
     * Anyone with shell access can already change every file and the database.
     */
    public static function commandLine(): self
    {
        return new self('console', 'cli', null);
    }

    public function can(string $permission): bool
    {
        return $this->permissions === null || \in_array($permission, $this->permissions, true);
    }
}
