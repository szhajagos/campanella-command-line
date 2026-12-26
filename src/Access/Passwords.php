<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Passwords are not changed with commands, because the command log would keep them.
 */
final readonly class Passwords
{
    private const int MINIMUM_LENGTH = 12;

    /** Bcrypt ignores everything after this many bytes. */
    private const int MAXIMUM_BYTES = 72;

    /** Belongs to no password. Checked when there is no user, so that the answer takes as long as for a real one. */
    private const string DUMMY_HASH = '$2y$12$K5NaUW4mx47flifLmxm/5.OX/iBpcdAHrNSuYOG66AtbDgMPBX.3a';

    public function __construct(private Connection $connection) {}

    /**
     * @throws CommandError when the password is not good enough
     */
    public function set(User $user, #[\SensitiveParameter] string $password): void
    {
        if ($user->aiMode !== null) {
            throw new CommandError(\sprintf('"%s" is an AI user and has no password. A person connects it, see: help ai.create', $user->name));
        }
        if (preg_match('/^[^\p{C}]+$/Du', $password) !== 1 || mb_strlen($password) < self::MINIMUM_LENGTH) {
            throw new CommandError(\sprintf('The password must be at least %d characters long, without control characters.', self::MINIMUM_LENGTH));
        }
        if (\strlen($password) > self::MAXIMUM_BYTES) {
            throw new CommandError(\sprintf('The password can be at most %d characters long, or fewer with accented letters.', self::MAXIMUM_BYTES));
        }

        $this->store($user->id, $password);
    }

    public function verify(?User $user, #[\SensitiveParameter] string $password): bool
    {
        $hash = $user === null
            ? false
            : $this->connection->fetchOne('SELECT hash FROM user_password WHERE user_id = ?', [$user->id]);
        $matches = password_verify($password, \is_string($hash) ? $hash : self::DUMMY_HASH);
        if (!$matches || $user === null || !\is_string($hash)) {
            return false;
        }
        if (password_needs_rehash($hash, \PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->store($user->id, $password);
        }

        return true;
    }

    private function store(int $userId, #[\SensitiveParameter] string $password): void
    {
        $this->connection->executeStatement(
            'INSERT INTO user_password (user_id, hash, changed_at) VALUES (?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE hash = VALUES(hash), changed_at = VALUES(changed_at)',
            [$userId, password_hash($password, \PASSWORD_BCRYPT, ['cost' => 12])],
        );
    }
}
