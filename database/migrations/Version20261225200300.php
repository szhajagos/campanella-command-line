<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225200300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Content queries of blocks';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE block
                ADD content_query VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                ADD content_limit INT UNSIGNED DEFAULT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE block DROP content_query, DROP content_limit');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
