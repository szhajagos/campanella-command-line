<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\CommandError;
use Campanella\Command\Registry;

/**
 * The permissions that exist: those that the commands ask for.
 */
final readonly class Permissions
{
    /** Stands for every permission. */
    public const string ALL = 'all';

    public function __construct(private Registry $registry) {}

    /**
     * @return array<string, non-empty-list<string>> the commands that need each permission
     */
    public function all(): array
    {
        $permissions = [];
        foreach ($this->registry->definitions as $definition) {
            $permissions[$definition->permission][] = $definition->name;
        }
        ksort($permissions);

        return $permissions;
    }

    /**
     * @throws CommandError when no command uses it
     */
    public function check(string $permission): string
    {
        return $permission === self::ALL || isset($this->all()[$permission])
            ? $permission
            : throw new CommandError(\sprintf('There is no permission named "%s". Try: permission list', $permission));
    }
}
