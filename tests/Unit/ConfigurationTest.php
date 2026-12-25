<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit;

use Campanella\Core\Configuration;
use Campanella\Core\InvalidConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    public function testDefaultsAreSafeForProduction(): void
    {
        $configuration = Configuration::fromArray([]);

        self::assertSame('prod', $configuration->environment);
        self::assertFalse($configuration->debug);
        self::assertSame(3306, $configuration->databasePort);
    }

    public function testEnvironmentVariablesOverrideTheEnvFile(): void
    {
        $directory = sys_get_temp_dir() . '/campanella-' . bin2hex(random_bytes(6));
        mkdir($directory);
        file_put_contents($directory . '/.env', "DB_USER=from_file\nCAMPANELLA_UNUSED=1\nAPP_ENV=from_file\n");
        $previousEnvironment = getenv('APP_ENV');
        $previousUser = getenv('DB_USER');
        putenv('APP_ENV=from_environment');
        putenv('DB_USER');

        try {
            $configuration = Configuration::load($directory);
        } finally {
            putenv($previousEnvironment === false ? 'APP_ENV' : 'APP_ENV=' . $previousEnvironment);
            putenv($previousUser === false ? 'DB_USER' : 'DB_USER=' . $previousUser);
            unlink($directory . '/.env');
            rmdir($directory);
        }

        self::assertSame('from_environment', $configuration->environment);
        self::assertSame('from_file', $configuration->databaseUser);
    }

    #[DataProvider('invalidPorts')]
    public function testInvalidPortIsRejected(string $port): void
    {
        $this->expectException(InvalidConfiguration::class);
        Configuration::fromArray(['DB_PORT' => $port]);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidPorts(): iterable
    {
        yield [''];
        yield ['abc'];
        yield ['0'];
        yield ['65536'];
    }
}
