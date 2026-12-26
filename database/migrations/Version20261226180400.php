<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'What the editors decided about incoming news';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE news_state (
                news_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                dismissed TINYINT(1) NOT NULL DEFAULT 0,
                duplicate_of BIGINT UNSIGNED DEFAULT NULL,
                article_id BIGINT UNSIGNED DEFAULT NULL,
                KEY news_state_duplicate (duplicate_of),
                KEY news_state_article (article_id),
                CONSTRAINT news_state_news FOREIGN KEY (news_id) REFERENCES news (id) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE news_state');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
