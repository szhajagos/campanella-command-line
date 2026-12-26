<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226170500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Authorization codes and tokens, stored as hashes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE oauth_token (
                token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                grant_id INT UNSIGNED NOT NULL,
                kind VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                KEY oauth_token_expires (expires_at),
                CONSTRAINT oauth_token_grant FOREIGN KEY (grant_id) REFERENCES oauth_grant (id) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE oauth_token');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
