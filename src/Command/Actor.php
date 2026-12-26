<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Who sent the command and what they may do.
 */
final readonly class Actor
{
    public const string COMMAND_LINE = 'cli';
    public const string WEB = 'web';

    /**
     * @param list<string>|null $permissions null means every permission
     * @param int|null          $userId      null for someone without an account, such as the command line
     */
    public function __construct(
        public string $name,
        public string $source,
        private ?array $permissions,
        public ?int $userId = null,
    ) {}

    /**
     * Anyone with shell access can already change every file and the database.
     */
    public static function commandLine(): self
    {
        return new self('console', self::COMMAND_LINE, null);
    }

    public function can(string $permission): bool
    {
        return $this->permissions === null || \in_array($permission, $this->permissions, true);
    }
}
