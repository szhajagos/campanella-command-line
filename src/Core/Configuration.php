<?php

declare(strict_types=1);

namespace Campanella\Core;

use Symfony\Component\Dotenv\Dotenv;

/**
 * Settings that differ between installations. Read once at start-up.
 */
final readonly class Configuration
{
    public function __construct(
        public string $environment,
        public bool $debug,
        public string $databaseHost,
        public int $databasePort,
        public string $databaseName,
        public string $databaseUser,
        #[\SensitiveParameter]
        public string $databasePassword,
    ) {}

    /**
     * Reads the optional .env file; real environment variables take precedence.
     */
    public static function load(string $projectRoot): self
    {
        $file = $projectRoot . '/.env';
        $values = [];

        if (is_file($file)) {
            $contents = file_get_contents($file);
            if ($contents === false) {
                throw new InvalidConfiguration('The .env file cannot be read.');
            }
            /** @var array<string, string> $values */
            $values = new Dotenv()->parse($contents, $file);
        }

        return self::fromArray(array_merge($values, getenv()));
    }

    /**
     * @param array<string, string> $values
     */
    public static function fromArray(#[\SensitiveParameter] array $values): self
    {
        $port = $values['DB_PORT'] ?? '3306';
        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            throw new InvalidConfiguration(\sprintf('DB_PORT must be a number between 1 and 65535, "%s" given.', $port));
        }

        return new self(
            environment: $values['APP_ENV'] ?? 'prod',
            debug: filter_var($values['APP_DEBUG'] ?? '0', \FILTER_VALIDATE_BOOL),
            databaseHost: $values['DB_HOST'] ?? 'localhost',
            databasePort: (int) $port,
            databaseName: $values['DB_NAME'] ?? '',
            databaseUser: $values['DB_USER'] ?? '',
            databasePassword: $values['DB_PASSWORD'] ?? '',
        );
    }
}
