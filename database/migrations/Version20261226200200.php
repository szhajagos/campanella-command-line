<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226200200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Charts of the revisions of articles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE article_revision
                ADD charts VARCHAR(700) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT ''
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE article_revision DROP charts');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
