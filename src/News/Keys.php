<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Keys that sources ask for, and those that webhooks have to show.
 *
 * They are not part of any command, because commands are logged.
 */
final readonly class Keys
{
    private const int MAXIMUM_LENGTH = 500;

    public function __construct(private Connection $connection) {}

    /**
     * Keeps the key for an API. It is sent only to the host that the source has now.
     */
    public function set(Source $source, #[\SensitiveParameter] string $key): void
    {
        if (preg_match('/^[\x21-\x7E]{1,' . self::MAXIMUM_LENGTH . '}$/D', $key) !== 1) {
            throw new CommandError(\sprintf('A key is 1 to %d characters long, without spaces and accents.', self::MAXIMUM_LENGTH));
        }
        $this->put($source, $key, Link::host($source->address));
    }

    /**
     * Makes a new key for a webhook. Only its hash is kept.
     */
    public function generate(Source $source): string
    {
        $key = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->put($source, hash('sha256', $key), '');

        return $key;
    }

    /**
     * The key of an API.
     *
     * @throws UnreadableNews if there is none for this host
     */
    public function get(Source $source): string
    {
        $key = $this->connection->fetchOne('SELECT value FROM source_key WHERE source = ? AND host = ?', [$source->name, Link::host($source->address)]);

        return \is_string($key)
            ? $key
            : throw new UnreadableNews(\sprintf('There is no key for %s. Set it on the server: bin/campanella source:key %s', Link::host($source->address), $source->name));
    }

    public function fits(string $source, #[\SensitiveParameter] string $key): bool
    {
        $hash = $this->connection->fetchOne("SELECT value FROM source_key WHERE source = ? AND host = ''", [$source]);

        return \is_string($hash) && hash_equals($hash, hash('sha256', $key));
    }

    private function put(Source $source, #[\SensitiveParameter] string $value, string $host): void
    {
        $this->connection->executeStatement('REPLACE INTO source_key (source, value, host) VALUES (?, ?, ?)', [$source->name, $value, $host]);
    }
}
