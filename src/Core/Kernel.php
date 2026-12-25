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
use Campanella\Content\ArticleAddress;
use Campanella\Content\ArticleCreateCommand;
use Campanella\Content\ArticleListCommand;
use Campanella\Content\ArticlePublishCommand;
use Campanella\Content\ArticleRemoveCommand;
use Campanella\Content\ArticleRenameCommand;
use Campanella\Content\ArticleRestoreCommand;
use Campanella\Content\ArticleRevisionsCommand;
use Campanella\Content\Articles;
use Campanella\Content\ArticleSetCommand;
use Campanella\Content\ArticleShowCommand;
use Campanella\Content\ArticleUnpublishCommand;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Campanella\Http\FrontController;
use Campanella\Layout\BlockCreateCommand;
use Campanella\Layout\BlockRemoveCommand;
use Campanella\Layout\BlockSetCommand;
use Campanella\Layout\ColumnAddCommand;
use Campanella\Layout\ColumnRemoveCommand;
use Campanella\Layout\ColumnSetCommand;
use Campanella\Layout\LayoutCreateCommand;
use Campanella\Layout\LayoutListCommand;
use Campanella\Layout\LayoutRemoveCommand;
use Campanella\Layout\Layouts;
use Campanella\Layout\LayoutShowCommand;
use Campanella\Layout\RegionAddCommand;
use Campanella\Layout\RegionRemoveCommand;
use Campanella\Routing\RouteBindCommand;
use Campanella\Routing\RouteCreateCommand;
use Campanella\Routing\RouteListCommand;
use Campanella\Routing\RouteOptions;
use Campanella\Routing\RouteRemoveCommand;
use Campanella\Routing\Routes;
use Campanella\Routing\RouteSetCommand;
use Campanella\Routing\RouteUnbindCommand;
use Campanella\Site\ConfigListCommand;
use Campanella\Site\ConfigResetCommand;
use Campanella\Site\ConfigSetCommand;
use Campanella\Site\Settings;
use Campanella\View\Templates;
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
    private Layouts $layouts;
    private Routes $routes;
    private Articles $articles;
    private ArticleAddress $articleAddress;
    private Templates $templates;
    private SystemStatus $status;

    public function __construct(string $projectRoot, ?Configuration $configuration = null)
    {
        $this->configuration = $configuration ?? Configuration::load($projectRoot);
        $this->connection = ConnectionFactory::create($this->configuration);
        $this->migrations = new Migrations($this->connection, $projectRoot . '/database/migrations');
        $this->status = new SystemStatus($this->connection, $this->migrations);
        $this->settings = new Settings($this->connection);
        $this->layouts = new Layouts($this->connection);
        $this->routes = new Routes($this->connection);
        $this->articles = new Articles($this->connection);
        $this->articleAddress = new ArticleAddress($this->routes);
        $this->templates = new Templates($projectRoot . '/templates');
    }

    public function console(): Application
    {
        $application = new Application(Version::NAME, Version::NUMBER);
        $application->addCommands([
            new StatusCommand($this->status),
            new MigrateCommand($this->migrations),
            new ExecCommand($this->commands(), $this->commandBus()),
        ]);

        if ($this->configuration->environment === 'dev') {
            $application->addCommands([
                new GenerateCommand($this->migrations->dependencies, 'database:generate-migration'),
            ]);
        }

        return $application;
    }

    public function commandBus(): CommandBus
    {
        return new CommandBus($this->connection, new CommandLog($this->connection));
    }

    public function frontController(): FrontController
    {
        return new FrontController(
            $this->routes,
            $this->layouts,
            $this->articles,
            $this->articleAddress,
            $this->settings,
            $this->templates,
            $this->status,
            $this->configuration->debug,
        );
    }

    /**
     * Every command of the command language.
     */
    public function commands(): Registry
    {
        $log = new CommandLog($this->connection);
        $routeOptions = new RouteOptions($this->layouts, $this->templates);
        $registry = new Registry();
        $registry->add(
            new HelpCommand($registry),
            new LogCommand($log),
            new UndoCommand($log),
            new RedoCommand($log),
            new ConfigListCommand($this->settings),
            new ConfigSetCommand(),
            new ConfigResetCommand(),
            new LayoutListCommand($this->layouts),
            new LayoutShowCommand($this->layouts),
            new LayoutCreateCommand(),
            new LayoutRemoveCommand($this->layouts),
            new RegionAddCommand($this->layouts),
            new RegionRemoveCommand($this->layouts),
            new ColumnAddCommand($this->layouts),
            new ColumnSetCommand($this->layouts),
            new ColumnRemoveCommand($this->layouts),
            new BlockCreateCommand($this->layouts),
            new BlockSetCommand($this->layouts),
            new BlockRemoveCommand($this->layouts, $this->routes),
            new RouteListCommand($this->routes),
            new RouteCreateCommand($routeOptions),
            new RouteSetCommand($routeOptions, $this->routes, $this->layouts),
            new RouteBindCommand($this->routes, $this->layouts),
            new RouteUnbindCommand($this->routes),
            new RouteRemoveCommand(),
            new ArticleListCommand($this->articles),
            new ArticleShowCommand($this->articles),
            new ArticleRevisionsCommand($this->articles),
            new ArticleCreateCommand($this->articles),
            new ArticleSetCommand($this->articles),
            new ArticleRestoreCommand($this->articles),
            new ArticlePublishCommand($this->articles, $this->articleAddress),
            new ArticleUnpublishCommand($this->articles),
            new ArticleRenameCommand($this->articles),
            new ArticleRemoveCommand($this->articles),
        );

        return $registry;
    }
}
