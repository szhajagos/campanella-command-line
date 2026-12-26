<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'News sources';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE source (
                name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                type VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                title VARCHAR(100) NOT NULL,
                address VARCHAR(1000) NOT NULL,
                minutes INT UNSIGNED NOT NULL,
                header VARCHAR(255) NOT NULL,
                fields VARCHAR(1000) NOT NULL,
                paused TINYINT(1) NOT NULL DEFAULT 0
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE source');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
