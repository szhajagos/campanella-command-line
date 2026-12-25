<?php

declare(strict_types=1);

namespace Campanella\Core;

use Campanella\Database\Migrations;
use Doctrine\DBAL\Connection;

/**
 * Checks whether the installation is able to work.
 */
final readonly class SystemStatus
{
    public function __construct(
        private Connection $connection,
        private Migrations $migrations,
    ) {}

    /**
     * @return list<StatusItem>
     */
    public function check(): array
    {
        $items = [new StatusItem('PHP', true, \PHP_VERSION)];

        try {
            $version = $this->connection->fetchOne('SELECT VERSION()');
            $items[] = new StatusItem('Database', true, \is_string($version) ? $version : 'connected');
            $pending = \count($this->migrations->pending());
            $items[] = new StatusItem(
                'Database schema',
                $pending === 0,
                $pending === 0 ? 'up to date' : \sprintf('%d pending, run database:migrate', $pending),
            );
        } catch (\Doctrine\DBAL\Exception $exception) {
            $items[] = new StatusItem('Database', false, $exception->getMessage());
        }

        return $items;
    }
}
