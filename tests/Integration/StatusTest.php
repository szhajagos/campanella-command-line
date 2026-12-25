<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Console\StatusCommand;
use Campanella\Core\SystemStatus;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Campanella\Http\FrontController;
use Campanella\Site\Settings;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;

final class StatusTest extends DatabaseTestCase
{
    public function testAWorkingInstallationIsHealthy(): void
    {
        new Migrations($this->connection, \dirname(__DIR__, 2) . '/database/migrations')->migrate();
        $tester = new CommandTester(new StatusCommand($this->systemStatus()));

        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('MariaDB', $tester->getDisplay());
    }

    public function testAnUnreachableDatabaseIsReported(): void
    {
        $tester = new CommandTester(new StatusCommand($this->systemStatus('127.0.0.1')));

        self::assertSame(1, $tester->execute([]));
        self::assertStringContainsString('FAILED', $tester->getDisplay());
    }

    public function testTechnicalDetailsAreHiddenOutsideDebugMode(): void
    {
        $public = new FrontController($this->systemStatus(), new Settings($this->connection), debug: false)->handle(Request::create('/'));
        $debug = new FrontController($this->systemStatus(), new Settings($this->connection), debug: true)->handle(Request::create('/'));

        self::assertStringNotContainsString(\PHP_VERSION, (string) $public->getContent());
        self::assertStringContainsString(\PHP_VERSION, (string) $debug->getContent());
    }

    private function systemStatus(string $databaseHost = ''): SystemStatus
    {
        $connection = ConnectionFactory::create(self::configuration($databaseHost));

        return new SystemStatus($connection, new Migrations($connection, \dirname(__DIR__, 2) . '/database/migrations'));
    }
}
