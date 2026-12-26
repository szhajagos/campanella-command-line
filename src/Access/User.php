<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\Actor;

/**
 * A user with everything their roles allow.
 */
final readonly class User
{
    public const int FIRST_ID = 1;

    /** What everyone who is signed in may do. */
    private const array BASIC_PERMISSIONS = ['help.read'];

    /**
     * @param list<string>      $roles
     * @param list<string>|null $permissions null means every permission
     */
    public function __construct(
        public int $id,
        public string $name,
        public bool $blocked,
        public string $createdAt,
        public bool $hasPassword,
        public array $roles,
        public ?array $permissions,
    ) {}

    /**
     * User 1 may do everything, whatever its roles are, so it cannot be demoted.
     */
    public function isFirst(): bool
    {
        return $this->id === self::FIRST_ID;
    }

    public function actor(string $source): Actor
    {
        $permissions = $this->permissions === null ? null : [...self::BASIC_PERMISSIONS, ...$this->permissions];

        return new Actor($this->name, $source, $permissions, $this->id);
    }
}
