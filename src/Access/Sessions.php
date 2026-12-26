<?php

declare(strict_types=1);

namespace Campanella\Access;

use Doctrine\DBAL\Connection;

/**
 * Who is signed in on the web.
 */
final readonly class Sessions
{
    private const int IDLE_HOURS = 12;
    private const int MAXIMUM_DAYS = 7;

    private const string VALID = 'last_seen_at > UTC_TIMESTAMP() - INTERVAL ' . self::IDLE_HOURS . ' HOUR
        AND created_at > UTC_TIMESTAMP() - INTERVAL ' . self::MAXIMUM_DAYS . ' DAY';

    public function __construct(private Connection $connection, private Users $users) {}

    /**
     * @return string the token for the cookie; the database only knows its hash
     */
    public function start(User $user): string
    {
        $this->connection->executeStatement('DELETE FROM user_session WHERE NOT (' . self::VALID . ')');
        $token = bin2hex(random_bytes(32));
        $this->connection->executeStatement(
            'INSERT INTO user_session (token_hash, user_id, created_at, last_seen_at) VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [self::hash($token), $user->id],
        );

        return $token;
    }

    /**
     * Asked at every request, so blocking a user or changing their roles has an effect at once.
     */
    public function user(string $token): ?User
    {
        $id = $this->connection->fetchOne('SELECT user_id FROM user_session WHERE token_hash = ? AND ' . self::VALID, [self::hash($token)]);
        $user = \is_int($id) ? $this->users->byId($id) : null;
        if ($user === null || $user->blocked) {
            return null;
        }
        $this->connection->executeStatement(
            'UPDATE user_session SET last_seen_at = UTC_TIMESTAMP() WHERE token_hash = ? AND last_seen_at < UTC_TIMESTAMP() - INTERVAL 1 MINUTE',
            [self::hash($token)],
        );

        return $user;
    }

    public function end(string $token): void
    {
        $this->connection->executeStatement('DELETE FROM user_session WHERE token_hash = ?', [self::hash($token)]);
    }

    /**
     * Also disconnects the apps that act as this user, or that this user has connected.
     */
    public function endAll(User $user): void
    {
        $this->connection->executeStatement('DELETE FROM oauth_grant WHERE ? IN (user_id, approved_by)', [$user->id]);
        $this->connection->executeStatement('DELETE FROM user_session WHERE user_id = ?', [$user->id]);
    }

    /**
     * Forms must send this back. Other sites can make a browser send the cookie, but they cannot know this.
     */
    public static function formToken(string $token): string
    {
        return hash_hmac('sha256', 'form', $token);
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
