<?php

declare(strict_types=1);

namespace Campanella\Core;

use Campanella\Console\MigrateCommand;
use Campanella\Console\StatusCommand;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Campanella\Http\FrontController;
use Doctrine\Migrations\Tools\Console\Command\GenerateCommand;
use Symfony\Component\Console\Application;

/**
 * Wires the parts of the system together for the command line and the web.
 */
final readonly class Kernel
{
    public Configuration $configuration;
    private Migrations $migrations;
    private SystemStatus $status;

    public function __construct(string $projectRoot)
    {
        $this->configuration = Configuration::load($projectRoot);
        $connection = ConnectionFactory::create($this->configuration);
        $this->migrations = new Migrations($connection, $projectRoot . '/database/migrations');
        $this->status = new SystemStatus($connection, $this->migrations);
    }

    public function console(): Application
    {
        $application = new Application(Version::NAME, Version::NUMBER);
        $application->addCommands([
            new StatusCommand($this->status),
            new MigrateCommand($this->migrations),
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
        return new FrontController($this->status, $this->configuration->debug);
    }
}
