<?php

declare(strict_types=1);

namespace Campanella\OAuth;

use Doctrine\DBAL\Connection;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds out who an app is. Its id is either the address of a document about it
 * (Client ID Metadata Document) or a number from its registration here (RFC 7591).
 */
final readonly class Clients
{
    private const string DOCUMENT_ADDRESS = '~^https://((?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*)/[a-z0-9._/-]*[a-z0-9_-][a-z0-9._/-]*$~Di';
    private const int MAXIMUM_BYTES = 65536;
    private const int MAXIMUM_REDIRECT_URIS = 10;
    /** Registrations without a sign-in are dropped after a day; until then, there can be this many. */
    private const int MAXIMUM_UNUSED = 200;

    /**
     * @param HttpClientInterface $http must refuse addresses of the internal network
     */
    public function __construct(private Connection $connection, private HttpClientInterface $http) {}

    /**
     * Only for people who are signed in, because it may send a request to an address that the app has chosen.
     *
     * @throws OAuthError
     */
    public function get(string $id): Client
    {
        if (\strlen($id) <= 255 && !str_contains($id, '/.') && preg_match(self::DOCUMENT_ADDRESS, $id, $match) === 1) {
            return $this->fromDocument($id, strtolower($match[1]));
        }

        /** @var array{name: string, redirect_uris: string}|false $row */
        $row = $this->connection->fetchAssociative('SELECT name, redirect_uris FROM oauth_client WHERE id = ?', [mb_scrub($id)]);
        if ($row === false) {
            throw new OAuthError(OAuthError::INVALID_CLIENT, 'This app is not known here. Remove the connector in the app and add it again.');
        }

        return new Client($id, $row['name'], null, self::redirectUris(json_decode($row['redirect_uris'], true)));
    }

    /**
     * @param array<mixed> $metadata
     *
     * @throws OAuthError
     */
    public function register(array $metadata): string
    {
        $uris = self::redirectUris($metadata['redirect_uris'] ?? null);
        $this->connection->executeStatement('DELETE FROM oauth_client WHERE created_at < UTC_TIMESTAMP() - INTERVAL 1 DAY AND ' . self::unused());
        if ($this->connection->fetchOne('SELECT COUNT(*) FROM oauth_client WHERE ' . self::unused()) >= self::MAXIMUM_UNUSED) {
            throw new OAuthError('temporarily_unavailable', 'Too many registrations. Try again tomorrow.');
        }

        $id = bin2hex(random_bytes(16));
        $this->connection->executeStatement(
            'INSERT INTO oauth_client (id, name, redirect_uris, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())',
            [$id, self::name($metadata), json_encode(array_column($uris, 'value'), \JSON_THROW_ON_ERROR)],
        );

        return $id;
    }

    private static function unused(): string
    {
        return 'NOT EXISTS (SELECT 1 FROM oauth_grant WHERE client_id = oauth_client.id)';
    }

    private function fromDocument(string $address, string $host): Client
    {
        try {
            $response = $this->http->request('GET', $address, [
                'headers' => ['Accept' => 'application/json'],
                'max_redirects' => 0,
                'timeout' => 5,
                'max_duration' => 8,
                'on_progress' => static function (int $received): void {
                    if ($received > self::MAXIMUM_BYTES) {
                        throw new \RuntimeException('The document is too long.');
                    }
                },
            ]);
            $metadata = $response->getStatusCode() === 200 ? json_decode($response->getContent(), true) : null;
        } catch (ExceptionInterface $exception) {
            error_log(\sprintf('The document of the app %s cannot be read: %s', $address, $exception->getMessage()));

            throw new OAuthError(OAuthError::INVALID_CLIENT, \sprintf('This site could not read the description of the app at %s. Try again later.', $address), $exception);
        }
        if (!\is_array($metadata) || ($metadata['client_id'] ?? null) !== $address) {
            throw new OAuthError(OAuthError::INVALID_CLIENT, \sprintf('There is no valid description of the app at %s.', $address));
        }

        return new Client($address, self::name($metadata), $host, self::redirectUris($metadata['redirect_uris'] ?? null));
    }

    /**
     * @param array<mixed> $metadata
     */
    private static function name(array $metadata): string
    {
        $name = $metadata['client_name'] ?? null;
        $name = \is_string($name) ? trim((string) preg_replace('/[\p{C}\s]+/u', ' ', mb_scrub($name))) : '';

        return $name === '' ? 'Unnamed app' : mb_substr($name, 0, 100);
    }

    /**
     * @return non-empty-list<RedirectUri>
     */
    private static function redirectUris(mixed $values): array
    {
        if (!\is_array($values) || $values === [] || \count($values) > self::MAXIMUM_REDIRECT_URIS) {
            throw new OAuthError(OAuthError::INVALID_CLIENT_METADATA, \sprintf('An app needs 1 to %d redirect_uris.', self::MAXIMUM_REDIRECT_URIS));
        }

        return array_map(
            static fn(mixed $value): RedirectUri => new RedirectUri(\is_string($value) ? $value : ''),
            array_values($values),
        );
    }
}
