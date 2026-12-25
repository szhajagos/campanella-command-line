<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225175100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Regions of layouts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE region (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                layout VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                position INT UNSIGNED NOT NULL,
                UNIQUE KEY region_name (layout, name),
                CONSTRAINT region_layout FOREIGN KEY (layout) REFERENCES layout (name)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE region');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
