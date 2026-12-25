<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225210100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tags of articles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE article_tag (
                article_id BIGINT UNSIGNED NOT NULL,
                tag VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                PRIMARY KEY (article_id, tag),
                CONSTRAINT article_tag_article FOREIGN KEY (article_id) REFERENCES article (id),
                CONSTRAINT article_tag_tag FOREIGN KEY (tag) REFERENCES tag (slug)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE article_tag');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
