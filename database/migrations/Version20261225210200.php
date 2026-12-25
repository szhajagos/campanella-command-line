<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225210200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Content queries of blocks can be limited to a tag';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE block
                ADD content_tag VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                ADD CONSTRAINT block_content_tag FOREIGN KEY (content_tag) REFERENCES tag (slug)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE block DROP FOREIGN KEY block_content_tag, DROP content_tag');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
