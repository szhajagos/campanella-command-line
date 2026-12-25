<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Console\MigrateCommand;
use Campanella\Database\Migrations;
use Campanella\Tests\Fixtures\Migrations\Version20260101000000;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Component\Console\Tester\CommandTester;

final class MigrationsTest extends DatabaseTestCase
{
    public function testDryRunChangesNothing(): void
    {
        self::assertSame([Version20260101000000::class], $this->fixtures()->migrate(dryRun: true));
        self::assertSame([], $this->tables());
    }

    public function testMigrationsRunOnlyOnce(): void
    {
        self::assertSame([Version20260101000000::class], $this->fixtures()->migrate());
        self::assertEqualsCanonicalizing(['example', 'schema_migration'], $this->tables());

        self::assertSame([], $this->fixtures()->pending());
        self::assertSame([], $this->fixtures()->migrate());
    }

    public function testTheProjectsOwnMigrationsApplyCleanly(): void
    {
        $migrations = new Migrations($this->connection, \dirname(__DIR__, 2) . '/database/migrations');
        $tester = new CommandTester(new MigrateCommand($migrations));

        self::assertSame(0, $tester->execute([]));
        self::assertSame([], $migrations->pending());
        self::assertFalse($this->connection->isTransactionActive(), 'Every migration must set isTransactional() to false.');
    }

    public function testTheSessionIsStrictAndUsesUtc(): void
    {
        self::assertSame('+00:00', $this->connection->fetchOne('SELECT @@session.time_zone'));

        $this->fixtures()->migrate();
        $this->expectException(DriverException::class);
        $this->connection->insert('example', ['id' => 1, 'name' => 'longer than five']);
    }

    private function fixtures(): Migrations
    {
        return new Migrations(
            $this->connection,
            \dirname(__DIR__) . '/Fixtures/Migrations',
            'Campanella\Tests\Fixtures\Migrations',
        );
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return $this->connection->createSchemaManager()->listTableNames();
    }
}
