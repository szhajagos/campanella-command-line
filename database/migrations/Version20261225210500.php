<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225210500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Items of menus';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE menu_item (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                menu VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                label VARCHAR(100) NOT NULL,
                address VARCHAR(1000) NOT NULL,
                position INT UNSIGNED NOT NULL,
                CONSTRAINT menu_item_menu FOREIGN KEY (menu) REFERENCES menu (name)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE menu_item');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
