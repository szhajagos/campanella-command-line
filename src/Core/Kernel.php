<?php

declare(strict_types=1);

namespace Campanella\Core;

use Campanella\Access\AccessGuard;
use Campanella\Access\Passwords;
use Campanella\Access\PermissionListCommand;
use Campanella\Access\Permissions;
use Campanella\Access\RoleCreateCommand;
use Campanella\Access\RoleGrantCommand;
use Campanella\Access\RoleListCommand;
use Campanella\Access\RoleRemoveCommand;
use Campanella\Access\RoleRevokeCommand;
use Campanella\Access\Roles;
use Campanella\Access\Sessions;
use Campanella\Access\SignIn;
use Campanella\Access\UserBlockCommand;
use Campanella\Access\UserCreateCommand;
use Campanella\Access\UserListCommand;
use Campanella\Access\UserRemoveCommand;
use Campanella\Access\UserRenameCommand;
use Campanella\Access\UserRoleAddCommand;
use Campanella\Access\UserRoleRemoveCommand;
use Campanella\Access\Users;
use Campanella\Access\UserShowCommand;
use Campanella\Access\UserUnblockCommand;
use Campanella\Ai\AiCreateCommand;
use Campanella\Ai\AiDisconnectCommand;
use Campanella\Ai\AiListCommand;
use Campanella\Ai\AiSetCommand;
use Campanella\Ai\Assistant;
use Campanella\Ai\ProposalApproveCommand;
use Campanella\Ai\ProposalListCommand;
use Campanella\Ai\ProposalRejectCommand;
use Campanella\Ai\Proposals;
use Campanella\Ai\ProposalShowCommand;
use Campanella\Chart\ChartCreateCommand;
use Campanella\Chart\ChartListCommand;
use Campanella\Chart\ChartRemoveCommand;
use Campanella\Chart\Charts;
use Campanella\Chart\ChartSetCommand;
use Campanella\Chart\ChartShowCommand;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandLog;
use Campanella\Command\HelpCommand;
use Campanella\Command\LogCommand;
use Campanella\Command\RedoCommand;
use Campanella\Command\Registry;
use Campanella\Command\Runner;
use Campanella\Command\UndoCommand;
use Campanella\Console\ExecCommand;
use Campanella\Console\MigrateCommand;
use Campanella\Console\NewsFetchCommand;
use Campanella\Console\NewsReceiveCommand;
use Campanella\Console\PasswordCommand;
use Campanella\Console\RunCommand;
use Campanella\Console\SourceKeyCommand;
use Campanella\Console\StatusCommand;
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
use Campanella\Content\ArticleTagCommand;
use Campanella\Content\ArticleUnpublishCommand;
use Campanella\Content\ArticleUntagCommand;
use Campanella\Content\ContentAddresses;
use Campanella\Content\Origins;
use Campanella\Content\TagCreateCommand;
use Campanella\Content\TagListCommand;
use Campanella\Content\TagRemoveCommand;
use Campanella\Content\TagRenameCommand;
use Campanella\Content\Tags;
use Campanella\Database\ConnectionFactory;
use Campanella\Database\Migrations;
use Campanella\Http\AdminController;
use Campanella\Http\FrontController;
use Campanella\Http\McpController;
use Campanella\Http\OAuthController;
use Campanella\Http\Overview;
use Campanella\Http\PrivatePages;
use Campanella\Http\WebhookController;
use Campanella\Layout\BlockCreateCommand;
use Campanella\Layout\BlockMoveCommand;
use Campanella\Layout\BlockOptions;
use Campanella\Layout\BlockRemoveCommand;
use Campanella\Layout\BlockSetCommand;
use Campanella\Layout\ColumnAddCommand;
use Campanella\Layout\ColumnMoveCommand;
use Campanella\Layout\ColumnRemoveCommand;
use Campanella\Layout\ColumnSetCommand;
use Campanella\Layout\LayoutCreateCommand;
use Campanella\Layout\LayoutListCommand;
use Campanella\Layout\LayoutRemoveCommand;
use Campanella\Layout\Layouts;
use Campanella\Layout\LayoutShowCommand;
use Campanella\Layout\RegionAddCommand;
use Campanella\Layout\RegionMoveCommand;
use Campanella\Layout\RegionRemoveCommand;
use Campanella\Navigation\MenuCreateCommand;
use Campanella\Navigation\MenuItemAddCommand;
use Campanella\Navigation\MenuItemMoveCommand;
use Campanella\Navigation\MenuItemRemoveCommand;
use Campanella\Navigation\MenuItemSetCommand;
use Campanella\Navigation\MenuListCommand;
use Campanella\Navigation\MenuRemoveCommand;
use Campanella\Navigation\Menus;
use Campanella\Navigation\MenuShowCommand;
use Campanella\News\Fetcher;
use Campanella\News\Inbox;
use Campanella\News\Keys;
use Campanella\News\NewsDismissCommand;
use Campanella\News\NewsListCommand;
use Campanella\News\NewsMergeCommand;
use Campanella\News\NewsRestoreCommand;
use Campanella\News\NewsSeparateCommand;
use Campanella\News\NewsShowCommand;
use Campanella\News\Reports;
use Campanella\News\SourceCreateCommand;
use Campanella\News\SourceListCommand;
use Campanella\News\SourcePauseCommand;
use Campanella\News\SourceRemoveCommand;
use Campanella\News\SourceResumeCommand;
use Campanella\News\Sources;
use Campanella\News\SourceSetCommand;
use Campanella\News\SourceShowCommand;
use Campanella\OAuth\Clients;
use Campanella\OAuth\Grants;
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
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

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
    private Tags $tags;
    private Charts $charts;
    private Articles $articles;
    private Menus $menus;
    private ContentAddresses $addresses;
    private Templates $templates;
    private SystemStatus $status;
    private Roles $roles;
    private Users $users;
    private Passwords $passwords;
    private Sessions $sessions;
    private Proposals $proposals;
    private Clients $clients;
    private Grants $grants;
    private Sources $sources;
    private Reports $reports;
    private Keys $keys;
    private Inbox $inbox;
    private Fetcher $fetcher;

    /**
     * @param HttpClientInterface|null $http for the addresses that apps and news sources name; must not reach the internal network
     */
    public function __construct(string $projectRoot, ?Configuration $configuration = null, ?HttpClientInterface $http = null)
    {
        $this->configuration = $configuration ?? Configuration::load($projectRoot);
        $this->connection = ConnectionFactory::create($this->configuration);
        $this->migrations = new Migrations($this->connection, $projectRoot . '/database/migrations');
        $this->status = new SystemStatus($this->connection, $this->migrations);
        $this->settings = new Settings($this->connection);
        $this->layouts = new Layouts($this->connection);
        $this->routes = new Routes($this->connection);
        $this->tags = new Tags($this->connection);
        $this->charts = new Charts($this->connection);
        $this->articles = new Articles($this->connection, $this->tags, $this->charts);
        $this->menus = new Menus($this->connection);
        $this->addresses = new ContentAddresses($this->routes);
        $this->templates = new Templates($projectRoot . '/templates');
        $this->roles = new Roles($this->connection);
        $this->users = new Users($this->connection, $this->roles);
        $this->passwords = new Passwords($this->connection);
        $this->sessions = new Sessions($this->connection, $this->users);
        $this->proposals = new Proposals($this->connection);
        $http ??= new NoPrivateNetworkHttpClient(HttpClient::create());
        $this->clients = new Clients($this->connection, $http);
        $this->grants = new Grants($this->connection, $this->users);
        $this->sources = new Sources($this->connection);
        $this->reports = new Reports($this->connection);
        $this->keys = new Keys($this->connection);
        $this->inbox = new Inbox($this->connection, $this->settings);
        $this->fetcher = new Fetcher($this->connection, $this->sources, $this->inbox, $this->keys, $http, $this->settings);
    }

    public function console(): Application
    {
        $application = new Application(Version::NAME, Version::NUMBER);
        $application->addCommands([
            new StatusCommand($this->status),
            new MigrateCommand($this->migrations),
            new ExecCommand($this->commands(), $this->commandBus()),
            new RunCommand($this->commands(), $this->commandBus()),
            new PasswordCommand($this->users, $this->passwords, $this->sessions),
            new NewsFetchCommand($this->sources, $this->fetcher),
            new NewsReceiveCommand($this->sources, $this->inbox),
            new SourceKeyCommand($this->sources, $this->keys),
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
        return new CommandBus($this->connection, new CommandLog($this->connection), new AccessGuard($this->users, $this->roles));
    }

    public function frontController(): FrontController
    {
        $insecureAllowed = $this->configuration->environment === 'dev';
        $pages = new PrivatePages($this->sessions, $this->settings, $this->templates, $insecureAllowed);
        $runner = new Runner($this->commands(), $this->commandBus());

        return new FrontController(
            $this->routes,
            $this->layouts,
            $this->articles,
            $this->tags,
            $this->charts,
            $this->menus,
            $this->addresses,
            $this->settings,
            $this->templates,
            $this->status,
            [
                new AdminController(
                    $pages,
                    $runner,
                    new SignIn($this->connection, $this->users, $this->passwords),
                    $this->passwords,
                    $this->sessions,
                    $this->proposals,
                    new Overview($this->articles, $this->routes, $this->menus, $this->addresses, $this->proposals, $this->sources, $this->reports),
                ),
                new OAuthController($pages, $this->clients, $this->grants, $this->users),
                new McpController(
                    new Assistant($this->connection, $runner, new CommandLog($this->connection), $this->proposals),
                    $this->grants,
                    $insecureAllowed,
                ),
                new WebhookController($this->sources, $this->keys, $this->inbox, $insecureAllowed),
            ],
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
        $blockOptions = new BlockOptions($this->tags, $this->menus, $this->charts);
        $origins = new Origins($this->reports);
        $registry = new Registry();
        $permissions = new Permissions($registry);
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
            new RegionMoveCommand($this->layouts),
            new RegionRemoveCommand($this->layouts),
            new ColumnAddCommand($this->layouts),
            new ColumnSetCommand($this->layouts),
            new ColumnMoveCommand($this->layouts),
            new ColumnRemoveCommand($this->layouts),
            new BlockCreateCommand($this->layouts, $blockOptions),
            new BlockSetCommand($this->layouts, $blockOptions),
            new BlockMoveCommand($this->layouts),
            new BlockRemoveCommand($this->layouts, $this->routes),
            new RouteListCommand($this->routes),
            new RouteCreateCommand($routeOptions),
            new RouteSetCommand($routeOptions, $this->routes, $this->layouts),
            new RouteBindCommand($this->routes, $this->layouts, $this->tags),
            new RouteUnbindCommand($this->routes),
            new RouteRemoveCommand(),
            new ArticleListCommand($this->articles),
            new ArticleShowCommand($this->articles, $this->tags),
            new ArticleRevisionsCommand($this->articles),
            new ArticleCreateCommand($this->articles, $origins, $this->charts),
            new ArticleSetCommand($this->articles, $origins, $this->charts),
            new ArticleRestoreCommand($this->articles),
            new ArticlePublishCommand($this->articles, $this->addresses),
            new ArticleUnpublishCommand($this->articles),
            new ArticleRenameCommand($this->articles),
            new ArticleTagCommand($this->articles, $this->tags),
            new ArticleUntagCommand($this->articles, $this->tags),
            new ArticleRemoveCommand($this->articles, $this->tags),
            new ChartListCommand($this->charts),
            new ChartShowCommand($this->charts),
            new ChartCreateCommand(),
            new ChartSetCommand($this->charts),
            new ChartRemoveCommand($this->charts),
            new TagListCommand($this->tags),
            new TagCreateCommand($this->tags),
            new TagRenameCommand($this->tags),
            new TagRemoveCommand($this->tags),
            new SourceListCommand($this->sources, $this->reports),
            new SourceShowCommand($this->sources),
            new SourceCreateCommand(),
            new SourceSetCommand($this->sources),
            new SourcePauseCommand($this->sources),
            new SourceResumeCommand($this->sources),
            new SourceRemoveCommand($this->sources),
            new NewsListCommand($this->reports, $this->sources),
            new NewsShowCommand($this->reports),
            new NewsDismissCommand($this->reports),
            new NewsRestoreCommand($this->reports),
            new NewsMergeCommand($this->reports),
            new NewsSeparateCommand($this->reports),
            new MenuListCommand($this->menus),
            new MenuShowCommand($this->menus),
            new MenuCreateCommand(),
            new MenuRemoveCommand($this->menus),
            new MenuItemAddCommand($this->menus),
            new MenuItemSetCommand($this->menus),
            new MenuItemMoveCommand($this->menus),
            new MenuItemRemoveCommand($this->menus),
            new UserListCommand($this->users),
            new UserShowCommand($this->users),
            new UserCreateCommand($this->users),
            new UserRenameCommand($this->users),
            new UserBlockCommand($this->users, $this->sessions),
            new UserUnblockCommand($this->users),
            new UserRemoveCommand($this->users),
            new UserRoleAddCommand($this->users, $this->roles),
            new UserRoleRemoveCommand($this->users),
            new RoleListCommand($this->roles),
            new RoleCreateCommand($this->roles),
            new RoleRemoveCommand($this->roles),
            new RoleGrantCommand($this->roles, $permissions),
            new RoleRevokeCommand($this->roles),
            new PermissionListCommand($permissions),
            new AiListCommand($this->users, $log, $this->grants),
            new AiCreateCommand($this->users),
            new AiSetCommand($this->users),
            new AiDisconnectCommand($this->users, $this->grants),
            new ProposalListCommand($this->proposals),
            new ProposalShowCommand($this->proposals),
            new ProposalApproveCommand($this->proposals, $this->users, new Runner($registry, $this->commandBus())),
            new ProposalRejectCommand($this->proposals),
        );

        return $registry;
    }
}
