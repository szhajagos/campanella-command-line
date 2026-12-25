<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225175200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Columns of regions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE layout_column (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                region_id BIGINT UNSIGNED NOT NULL,
                width TINYINT UNSIGNED NOT NULL,
                position INT UNSIGNED NOT NULL,
                CONSTRAINT layout_column_region FOREIGN KEY (region_id) REFERENCES region (id)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE layout_column');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
