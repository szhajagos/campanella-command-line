<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sources and the share of AI in the revisions of articles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE article_revision
                ADD sources TEXT NOT NULL DEFAULT '[]',
                ADD ai VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'none'
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE article_revision DROP sources, DROP ai');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
