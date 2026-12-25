<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225200100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Revisions of articles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE article_revision (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                article_id BIGINT UNSIGNED NOT NULL,
                number INT UNSIGNED NOT NULL,
                title VARCHAR(255) NOT NULL,
                lead_text TEXT NOT NULL,
                body MEDIUMTEXT NOT NULL,
                format VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                author VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY article_revision_number (article_id, number),
                CONSTRAINT article_revision_article FOREIGN KEY (article_id) REFERENCES article (id)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE article_revision');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
