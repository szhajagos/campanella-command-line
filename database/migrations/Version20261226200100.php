<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226200100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Blocks can show a chart';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE block
                ADD chart VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                ADD CONSTRAINT block_chart FOREIGN KEY (chart) REFERENCES chart (name)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE block DROP FOREIGN KEY block_chart, DROP chart');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
