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
    public const string MCP = 'mcp';
    /** Proposed by an AI user and approved by a person. */
    public const string APPROVED = 'approved';

    /** Whatever its roles say, an AI user can never give itself or others more rights. */
    public const array NEVER_FOR_AI = ['user.manage', 'role.manage', 'ai.manage', 'proposal.decide'];

    /**
     * @param list<string>|null $permissions null means every permission
     * @param int|null          $userId      null for someone without an account, such as the command line
     */
    public function __construct(
        public string $name,
        public string $source,
        private ?array $permissions,
        public ?int $userId = null,
        public bool $isAi = false,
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
        if ($this->isAi && \in_array($permission, self::NEVER_FOR_AI, true)) {
            return false;
        }

        return $this->permissions === null || \in_array($permission, $this->permissions, true);
    }

    /**
     * The same user, but only with the permissions that the other one has, too.
     */
    public function limitedTo(self $other): self
    {
        $permissions = match (true) {
            $this->permissions === null => $other->permissions,
            $other->permissions === null => $this->permissions,
            default => array_values(array_intersect($this->permissions, $other->permissions)),
        };

        return new self($this->name, $this->source, $permissions, $this->userId, $this->isAi);
    }
}
