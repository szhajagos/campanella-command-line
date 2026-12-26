<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Incoming news';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE news (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                source VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                item_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                title VARCHAR(500) NOT NULL,
                content MEDIUMTEXT NOT NULL,
                link VARCHAR(2000) NOT NULL,
                link_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                published_at DATETIME NOT NULL,
                received_at DATETIME NOT NULL,
                seen_at DATETIME NOT NULL,
                corrected_at DATETIME DEFAULT NULL,
                UNIQUE KEY news_item (source, item_hash),
                KEY news_link (link_hash),
                KEY news_received (received_at),
                KEY news_seen (seen_at)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE news');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
