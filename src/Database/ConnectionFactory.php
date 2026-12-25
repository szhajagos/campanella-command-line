<?php

declare(strict_types=1);

namespace Campanella\Database;

use Campanella\Core\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Pdo\Mysql;

final class ConnectionFactory
{
    /**
     * The connection is lazy: nothing is opened until the first query.
     */
    public static function create(Configuration $configuration): Connection
    {
        return DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'host' => $configuration->databaseHost,
            'port' => $configuration->databasePort,
            'dbname' => $configuration->databaseName,
            'user' => $configuration->databaseUser,
            'password' => $configuration->databasePassword,
            'charset' => 'utf8mb4',
            'driverOptions' => [
                \PDO::ATTR_TIMEOUT => 5,
                // Hosting providers differ in these, so they are set explicitly.
                Mysql::ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '+00:00'",
            ],
        ]);
    }
}
