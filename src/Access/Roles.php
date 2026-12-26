<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\CommandError;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Reads roles. Changes are made by the commands.
 */
final readonly class Roles
{
    public const string TABLE = 'role';
    public const string PERMISSION_TABLE = 'role_permission';

    public function __construct(private Connection $connection) {}

    public function exists(string $role): bool
    {
        return $this->connection->fetchOne('SELECT 1 FROM role WHERE name = ?', [$role]) !== false;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $role): string
    {
        return $this->exists($role) ? $role : throw new CommandError(\sprintf('There is no role named "%s". Try: role list', $role));
    }

    /**
     * @return list<array{role: string, permissions: string, users: string}>
     */
    public function all(): array
    {
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn('SELECT name FROM role ORDER BY name');

        return array_map(fn(string $role): array => [
            'role' => $role,
            'permissions' => implode(', ', $this->permissions($role)),
            'users' => implode(', ', $this->usersWith($role)),
        ], $names);
    }

    /**
     * @return list<string>
     */
    public function permissions(string ...$roles): array
    {
        /** @var list<string> $permissions */
        $permissions = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT permission FROM role_permission WHERE role IN (?) ORDER BY permission',
            [$roles],
            [ArrayParameterType::STRING],
        );

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public function usersWith(string $role): array
    {
        /** @var list<string> $users */
        $users = $this->connection->fetchFirstColumn(
            'SELECT u.name FROM user u JOIN user_role r ON r.user_id = u.id WHERE r.role = ? ORDER BY u.name',
            [$role],
        );

        return $users;
    }
}
