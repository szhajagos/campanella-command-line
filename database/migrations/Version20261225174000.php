<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225174000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Command log';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE command_log (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                executed_at DATETIME(6) NOT NULL,
                actor VARCHAR(64) NOT NULL,
                source VARCHAR(16) NOT NULL,
                permission VARCHAR(64) NOT NULL,
                command VARCHAR(64) NOT NULL,
                arguments LONGTEXT NOT NULL,
                status VARCHAR(16) NOT NULL,
                message TEXT NOT NULL,
                changes LONGTEXT NOT NULL,
                target_id BIGINT UNSIGNED DEFAULT NULL,
                undone TINYINT UNSIGNED NOT NULL DEFAULT 0,
                KEY command_log_target (target_id),
                CONSTRAINT command_log_target FOREIGN KEY (target_id) REFERENCES command_log (id)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE command_log');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
