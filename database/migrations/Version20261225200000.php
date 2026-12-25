<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Articles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE article (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                latest_revision INT UNSIGNED NOT NULL,
                published_revision INT UNSIGNED DEFAULT NULL,
                published_at DATETIME DEFAULT NULL,
                UNIQUE KEY article_slug (slug),
                KEY article_published (published_at, id)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE article');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
