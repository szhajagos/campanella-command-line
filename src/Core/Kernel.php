<?php

declare(strict_types=1);

namespace Campanella\Core;

use Campanella\Command\CommandBus;
use Campanella\Command\CommandLog;
use Campanella\Command\HelpCommand;
use Campanella\Command\LogCommand;
use Campanella\Command\RedoCommand;
use Campanella\Command\Registry;
use Campanella\Command\UndoCommand;
use Campanella\Console\ExecCommand;
use Campanella\Console\MigrateCommand;
use Campanella\Console\StatusCommand;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Campanella\Http\FrontController;
use Campanella\Site\ConfigListCommand;
use Campanella\Site\ConfigResetCommand;
use Campanella\Site\ConfigSetCommand;
use Campanella\Site\Settings;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\Tools\Console\Command\GenerateCommand;
use Symfony\Component\Console\Application;

/**
 * Wires the parts of the system together for the command line and the web.
 */
final readonly class Kernel
{
    public Configuration $configuration;
    private Connection $connection;
    private Migrations $migrations;
    private Settings $settings;
    private SystemStatus $status;

    public function __construct(string $projectRoot)
    {
        $this->configuration = Configuration::load($projectRoot);
        $this->connection = ConnectionFactory::create($this->configuration);
        $this->migrations = new Migrations($this->connection, $projectRoot . '/database/migrations');
        $this->status = new SystemStatus($this->connection, $this->migrations);
        $this->settings = new Settings($this->connection);
    }

    public function console(): Application
    {
        $log = new CommandLog($this->connection);
        $application = new Application(Version::NAME, Version::NUMBER);
        $application->addCommands([
            new StatusCommand($this->status),
            new MigrateCommand($this->migrations),
            new ExecCommand($this->commands($log), new CommandBus($this->connection, $log)),
        ]);

        if ($this->configuration->environment === 'dev') {
            $application->addCommands([
                new GenerateCommand($this->migrations->dependencies, 'database:generate-migration'),
            ]);
        }

        return $application;
    }

    public function frontController(): FrontController
    {
        return new FrontController($this->status, $this->settings, $this->configuration->debug);
    }

    /**
     * Every command of the command language.
     */
    private function commands(CommandLog $log): Registry
    {
        $registry = new Registry();
        $registry->add(
            new HelpCommand($registry),
            new LogCommand($log),
            new UndoCommand($log),
            new RedoCommand($log),
            new ConfigListCommand($this->settings),
            new ConfigSetCommand(),
            new ConfigResetCommand(),
        );

        return $registry;
    }
}
