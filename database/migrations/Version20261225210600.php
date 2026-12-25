<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225210600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Blocks that show a menu';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE block
                ADD menu VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                ADD CONSTRAINT block_menu FOREIGN KEY (menu) REFERENCES menu (name)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE block DROP FOREIGN KEY block_menu, DROP menu');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
