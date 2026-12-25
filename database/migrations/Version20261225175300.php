<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225175300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Blocks in regions and columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE block (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                region_id BIGINT UNSIGNED NOT NULL,
                column_id BIGINT UNSIGNED DEFAULT NULL,
                type VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                content MEDIUMTEXT NOT NULL,
                position INT UNSIGNED NOT NULL,
                CONSTRAINT block_region FOREIGN KEY (region_id) REFERENCES region (id),
                CONSTRAINT block_column FOREIGN KEY (column_id) REFERENCES layout_column (id)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE block');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
