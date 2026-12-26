<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'What happened at the last visit of a news source';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE source_state (
                source VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                visited VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
                etag VARCHAR(255) NOT NULL DEFAULT '',
                modified VARCHAR(255) NOT NULL DEFAULT '',
                tried_at DATETIME DEFAULT NULL,
                succeeded_at DATETIME DEFAULT NULL,
                failures INT UNSIGNED NOT NULL DEFAULT 0,
                error VARCHAR(500) NOT NULL DEFAULT '',
                CONSTRAINT source_state_source FOREIGN KEY (source) REFERENCES source (name) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE source_state');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
