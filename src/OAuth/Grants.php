<?php

declare(strict_types=1);

namespace Campanella\OAuth;

use Campanella\Access\User;
use Campanella\Access\Users;
use Doctrine\DBAL\Connection;

/**
 * Which apps may act as an AI user, and their codes and tokens. The database only knows the hashes of these.
 */
final readonly class Grants
{
    /** What a person needs to connect an app. */
    public const string PERMISSION = 'ai.manage';

    public const int ACCESS_SECONDS = 3600;

    private const string CODE = 'code';
    private const string ACCESS = 'access';
    private const string REFRESH = 'refresh';
    private const array SECONDS = [self::CODE => 300, self::ACCESS => self::ACCESS_SECONDS, self::REFRESH => 90 * 86400];

    /** An app that lost the answer may send its last refresh token again for this long. */
    private const int RETRY_SECONDS = 60;

    public function __construct(private Connection $connection, private Users $users) {}

    /**
     * @return string the authorization code for the app
     */
    public function approve(User $user, User $approver, Client $client, RedirectUri $redirectUri, string $codeChallenge): string
    {
        $this->removeExpired();
        $this->connection->executeStatement(
            'INSERT INTO oauth_grant (user_id, approved_by, client_id, app, redirect_uri, code_challenge, created_at) VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [$user->id, $approver->id, $client->id, $client->label(), $redirectUri->value, $codeChallenge],
        );

        return $this->issue((int) $this->connection->lastInsertId(), self::CODE);
    }

    /**
     * @return array{access: string, refresh: string}
     *
     * @throws OAuthError
     */
    public function exchangeCode(string $code, string $clientId, ?string $redirectUri, string $codeVerifier): array
    {
        return $this->exchange(self::CODE, $code, static fn(array $grant): bool => $grant['client_id'] === $clientId
            && ($redirectUri === null || $grant['redirect_uri'] === $redirectUri)
            && hash_equals($grant['code_challenge'], self::challenge($codeVerifier)));
    }

    /**
     * @return array{access: string, refresh: string}
     *
     * @throws OAuthError
     */
    public function refresh(string $token, string $clientId): array
    {
        return $this->exchange(self::REFRESH, $token, static fn(array $grant): bool => $grant['client_id'] === $clientId);
    }

    /**
     * Asked at every request, so blocking a user or changing their roles has an effect at once.
     */
    public function user(string $accessToken): ?User
    {
        /** @var array{id: int, user_id: int, approved_by: int}|false $grant */
        $grant = $this->connection->fetchAssociative(
            'SELECT g.id, g.user_id, g.approved_by FROM oauth_token t JOIN oauth_grant g ON g.id = t.grant_id
             WHERE t.token_hash = ? AND t.kind = ? AND t.expires_at > UTC_TIMESTAMP()',
            [self::hash($accessToken), self::ACCESS],
        );
        $user = $grant === false ? null : $this->validUser($grant['user_id'], $grant['approved_by']);
        if ($grant === false || $user === null) {
            return null;
        }
        $this->connection->executeStatement(
            'UPDATE oauth_grant SET last_used_at = UTC_TIMESTAMP() WHERE id = ? AND (last_used_at IS NULL OR last_used_at < UTC_TIMESTAMP() - INTERVAL 1 MINUTE)',
            [$grant['id']],
        );

        return $user;
    }

    public function revokeAll(User $user): int
    {
        return (int) $this->connection->executeStatement('DELETE FROM oauth_grant WHERE user_id = ?', [$user->id]);
    }

    /**
     * @return list<string> one line per connected app
     */
    public function describe(User $user): array
    {
        /** @var list<array{app: string, approver: string, created_at: string, last_used_at: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT g.app, u.name AS approver, g.created_at, g.last_used_at FROM oauth_grant g JOIN user u ON u.id = g.approved_by
             WHERE g.user_id = ? AND EXISTS (SELECT 1 FROM oauth_token t WHERE t.grant_id = g.id AND t.kind = 'refresh' AND t.expires_at > UTC_TIMESTAMP())
             ORDER BY g.id",
            [$user->id],
        );

        return array_map(static fn(array $row): string => \sprintf(
            '%s, connected by %s at %s UTC, last used: %s',
            $row['app'],
            $row['approver'],
            $row['created_at'],
            $row['last_used_at'] === null ? 'never' : $row['last_used_at'] . ' UTC',
        ), $rows);
    }

    /**
     * The code challenge that belongs to a verifier (RFC 7636, S256).
     */
    public static function challenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    /**
     * Turns a code or a refresh token, which work once, into a new pair of tokens.
     *
     * @param \Closure(array{client_id: string, redirect_uri: string, code_challenge: string}): bool $belongs
     *
     * @return array{access: string, refresh: string}
     */
    private function exchange(string $kind, string $token, \Closure $belongs): array
    {
        $tokens = $this->connection->transactional(function () use ($kind, $token, $belongs): ?array {
            /** @var array{grant_id: int, used_seconds: int|null, client_id: string, redirect_uri: string, code_challenge: string, user_id: int, approved_by: int}|false $grant */
            $grant = $this->connection->fetchAssociative(
                'SELECT t.grant_id, TIMESTAMPDIFF(SECOND, t.used_at, UTC_TIMESTAMP()) AS used_seconds, g.client_id, g.redirect_uri, g.code_challenge, g.user_id, g.approved_by
                 FROM oauth_token t JOIN oauth_grant g ON g.id = t.grant_id
                 WHERE t.token_hash = ? AND t.kind = ? AND t.expires_at > UTC_TIMESTAMP() FOR UPDATE',
                [self::hash($token), $kind],
            );
            if ($grant === false || !$belongs($grant)) {
                return null;
            }
            if ($grant['used_seconds'] !== null && ($kind === self::CODE || $grant['used_seconds'] > self::RETRY_SECONDS)) {
                // Two parties have it, and one of them has stolen it. Nobody can tell which, so both lose access.
                $this->connection->executeStatement('DELETE FROM oauth_grant WHERE id = ?', [$grant['grant_id']]);

                return null;
            }
            if ($this->validUser($grant['user_id'], $grant['approved_by']) === null) {
                return null;
            }
            $this->connection->executeStatement(
                'UPDATE oauth_token SET used_at = COALESCE(used_at, UTC_TIMESTAMP()) WHERE token_hash = ?',
                [self::hash($token)],
            );

            return [
                'access' => $this->issue($grant['grant_id'], self::ACCESS),
                'refresh' => $this->issue($grant['grant_id'], self::REFRESH),
            ];
        });
        if ($tokens === null) {
            throw new OAuthError(OAuthError::INVALID_GRANT, 'This code or token is not valid any more. Connect again.');
        }
        $this->removeExpired();

        return $tokens;
    }

    /**
     * The AI user, unless it or the person behind the connection has lost the right to it.
     */
    private function validUser(int $id, int $approverId): ?User
    {
        $user = $this->users->byId($id);
        $approver = $this->users->byId($approverId);
        $isValid = $user?->aiMode !== null && !$user->blocked
            && $approver !== null && !$approver->blocked && $approver->actor('')->can(self::PERMISSION);

        return $isValid ? $user : null;
    }

    private function issue(int $grantId, string $kind): string
    {
        $token = bin2hex(random_bytes(32));
        $this->connection->executeStatement(
            'INSERT INTO oauth_token (token_hash, grant_id, kind, expires_at) VALUES (?, ?, ?, UTC_TIMESTAMP() + INTERVAL ? SECOND)',
            [self::hash($token), $grantId, $kind, self::SECONDS[$kind]],
        );

        return $token;
    }

    private function removeExpired(): void
    {
        $this->connection->executeStatement('DELETE FROM oauth_token WHERE expires_at < UTC_TIMESTAMP()');
        $this->connection->executeStatement('DELETE FROM oauth_grant WHERE NOT EXISTS (SELECT 1 FROM oauth_token WHERE grant_id = oauth_grant.id)');
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
