<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Checks names and passwords, and slows down guessing.
 */
final readonly class SignIn
{
    private const int MINUTES = 15;
    private const int PER_NETWORK = 10;

    /** Higher, so that a stranger cannot easily lock a user out, but low enough against many computers at once. */
    private const int PER_NAME = 100;

    public function __construct(
        private Connection $connection,
        private Users $users,
        private Passwords $passwords,
    ) {}

    /**
     * @throws CommandError when the name, the password or the number of attempts is wrong
     */
    public function check(string $name, #[\SensitiveParameter] string $password, string $address): User
    {
        $name = mb_substr(mb_scrub(mb_strtolower(trim($name))), 0, 64);
        $network = self::network($address);

        // Counted before the password is checked, so that parallel attempts cannot slip through.
        $this->connection->executeStatement('DELETE FROM sign_in_attempt WHERE attempted_at < UTC_TIMESTAMP() - INTERVAL ' . self::MINUTES . ' MINUTE');
        $this->connection->executeStatement(
            'INSERT INTO sign_in_attempt (attempted_at, name, network) VALUES (UTC_TIMESTAMP(), ?, ?)',
            [$name, $network],
        );
        $attempt = (int) $this->connection->lastInsertId();
        if ($this->count('network', $network) > self::PER_NETWORK || $this->count('name', $name) > self::PER_NAME) {
            $this->forget($attempt);

            throw new TooManyAttempts(\sprintf('Too many failed attempts. Try again in %d minutes.', self::MINUTES));
        }

        $user = $this->users->find($name);
        if (!$this->passwords->verify($user, $password) || $user === null || $user->blocked) {
            throw new CommandError('The name or the password is wrong.');
        }
        $this->forget($attempt);

        return $user;
    }

    private function count(string $column, string $value): int
    {
        /** @var int $count */
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM sign_in_attempt WHERE $column = ?", [$value]);

        return $count;
    }

    private function forget(int $attempt): void
    {
        $this->connection->executeStatement('DELETE FROM sign_in_attempt WHERE id = ?', [$attempt]);
    }

    /**
     * One IPv6 customer has at least a whole /64 network to choose addresses from.
     */
    private static function network(string $address): string
    {
        $binary = filter_var($address, \FILTER_VALIDATE_IP) === false ? false : inet_pton($address);
        if ($binary === false) {
            return '';
        }
        $isIpv4 = \strlen($binary) === 4 || str_starts_with($binary, "\0\0\0\0\0\0\0\0\0\0\xFF\xFF");

        return (string) inet_ntop($isIpv4 ? $binary : substr($binary, 0, 8) . str_repeat("\0", 8));
    }
}
