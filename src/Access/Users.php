<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Ai\AiMode;
use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads users. Changes are made by the commands.
 */
final readonly class Users
{
    public const string TABLE = 'user';
    public const string ROLE_TABLE = 'user_role';

    /** The name that the command log uses for people with shell access. */
    private const string RESERVED_NAME = 'console';

    private const string SELECT = 'SELECT u.id, u.name, u.blocked, u.created_at, u.ai_mode, u.ai_limit, p.user_id IS NOT NULL AS has_password
        FROM user u LEFT JOIN user_password p ON p.user_id = u.id ';

    public function __construct(private Connection $connection, private Roles $roles) {}

    public function byId(int $id): ?User
    {
        return $this->select('WHERE u.id = ?', $id)[0] ?? null;
    }

    public function find(string $name): ?User
    {
        return $this->select('WHERE u.name = ?', $name)[0] ?? null;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $name): User
    {
        return $this->find($name) ?? throw new CommandError(\sprintf('There is no user named "%s". Try: user list', $name));
    }

    /**
     * @return list<User>
     */
    public function all(): array
    {
        return $this->select('ORDER BY u.id');
    }

    /**
     * @return list<User>
     */
    public function ai(): array
    {
        return $this->select('WHERE u.ai_mode IS NOT NULL ORDER BY u.name');
    }

    /**
     * @throws CommandError when it does not exist or is a person
     */
    public function getAi(string $name): User
    {
        $user = $this->get($name);

        return $user->aiMode !== null ? $user : throw new CommandError(\sprintf('"%s" is not an AI user. Try: ai list', $name));
    }

    /**
     * @throws CommandError when the name cannot be used
     */
    public function checkNewName(string $name): string
    {
        if ($name === self::RESERVED_NAME) {
            throw new CommandError(\sprintf('The name "%s" is reserved: the command log uses it for the command line.', $name));
        }

        return $this->find($name) === null ? $name : throw new CommandError(\sprintf('There is already a user named "%s".', $name));
    }

    /**
     * @return list<User>
     */
    private function select(string $condition, string|int ...$values): array
    {
        /** @var list<array{id: int, name: string, blocked: int, created_at: string, ai_mode: string|null, ai_limit: int|null, has_password: int}> $rows */
        $rows = $this->connection->fetchAllAssociative(self::SELECT . $condition, array_values($values));

        return array_map(function (array $row): User {
            /** @var list<string> $roles */
            $roles = $this->connection->fetchFirstColumn('SELECT role FROM user_role WHERE user_id = ? ORDER BY role', [$row['id']]);
            $permissions = $this->roles->permissions(...$roles);
            $everything = $row['id'] === User::FIRST_ID || \in_array(Permissions::ALL, $permissions, true);

            return new User(
                $row['id'],
                $row['name'],
                $row['blocked'] === 1,
                $row['created_at'],
                $row['has_password'] === 1,
                $roles,
                $everything ? null : $permissions,
                $row['ai_mode'] === null ? null : AiMode::from($row['ai_mode']),
                $row['ai_limit'] ?? 0,
            );
        }, $rows);
    }
}
