<?php

declare(strict_types=1);

namespace Campanella\Database;

use Doctrine\DBAL\Connection;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Metadata\MigrationPlan;
use Doctrine\Migrations\MigratorConfiguration;

/**
 * Brings the database schema up to date with the migration classes.
 */
final readonly class Migrations
{
    public DependencyFactory $dependencies;

    public function __construct(
        Connection $connection,
        string $directory,
        string $namespace = 'Campanella\Migrations',
    ) {
        $this->dependencies = DependencyFactory::fromConnection(
            new ConfigurationArray([
                'migrations_paths' => [$namespace => $directory],
                'table_storage' => ['table_name' => 'schema_migration'],
                // MariaDB commits implicitly at every schema change,
                // so a surrounding transaction would only pretend to be safe.
                'transactional' => false,
                'all_or_nothing' => false,
            ]),
            new ExistingConnection($connection),
        );
    }

    /**
     * @return list<string>
     */
    public function pending(): array
    {
        $versions = [];
        foreach ($this->dependencies->getMigrationStatusCalculator()->getNewMigrations()->getItems() as $migration) {
            $versions[] = (string) $migration->getVersion();
        }

        return $versions;
    }

    /**
     * Runs the pending migrations in order.
     *
     * @return list<string> the versions that were applied, or would be in a dry run
     */
    public function migrate(bool $dryRun = false): array
    {
        $pending = $this->pending();
        if ($dryRun || $pending === []) {
            return $pending;
        }

        $this->dependencies->getMetadataStorage()->ensureInitialized();
        $plan = $this->dependencies->getMigrationPlanCalculator()->getPlanUntilVersion(
            $this->dependencies->getVersionAliasResolver()->resolveVersionAlias('latest'),
        );
        $this->dependencies->getMigrator()->migrate($plan, new MigratorConfiguration());

        return array_map(
            static fn(MigrationPlan $item): string => (string) $item->getVersion(),
            array_values($plan->getItems()),
        );
    }
}
