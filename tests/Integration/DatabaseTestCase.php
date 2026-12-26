<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Core\Configuration;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Works in the separate "campanella_test" database and empties it before each test.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Connection $connection;

    protected function setUp(): void
    {
        $this->connection = ConnectionFactory::create(self::configuration());

        $this->connection->executeStatement('SET foreign_key_checks = 0');
        foreach ($this->connection->createSchemaManager()->listTableNames() as $table) {
            $this->connection->executeStatement('DROP TABLE ' . $this->connection->quoteSingleIdentifier($table));
        }
        $this->connection->executeStatement('SET foreign_key_checks = 1');
    }

    protected static function configuration(string $databaseHost = '', bool $debug = false): Configuration
    {
        $values = getenv();
        $values['APP_ENV'] = 'prod';
        $values['DB_NAME'] = 'campanella_test';
        $values['APP_DEBUG'] = $debug ? '1' : '0';
        if ($databaseHost !== '') {
            $values['DB_HOST'] = $databaseHost;
        }

        return Configuration::fromArray($values);
    }

    protected function projectMigrations(): Migrations
    {
        return new Migrations($this->connection, \dirname(__DIR__, 2) . '/database/migrations');
    }
}
