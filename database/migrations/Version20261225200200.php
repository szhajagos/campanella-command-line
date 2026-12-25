<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225200200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The published revision of an article must exist';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE article
                ADD CONSTRAINT article_published_revision FOREIGN KEY (id, published_revision) REFERENCES article_revision (article_id, number)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY article_published_revision');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
