<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Charts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE chart (
                name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                type VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                title VARCHAR(160) NOT NULL,
                subtitle VARCHAR(160) NOT NULL,
                data MEDIUMTEXT NOT NULL,
                unit VARCHAR(16) NOT NULL,
                highlight VARCHAR(60) NOT NULL,
                source VARCHAR(160) NOT NULL,
                link VARCHAR(1500) NOT NULL
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE chart');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
