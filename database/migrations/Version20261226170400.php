<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226170400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Apps that may act as an AI user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE oauth_grant (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                approved_by INT UNSIGNED NOT NULL,
                client_id VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                app VARCHAR(255) NOT NULL,
                redirect_uri VARCHAR(1000) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                code_challenge CHAR(43) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                created_at DATETIME NOT NULL,
                last_used_at DATETIME DEFAULT NULL,
                KEY oauth_grant_client (client_id),
                CONSTRAINT oauth_grant_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE,
                CONSTRAINT oauth_grant_approved_by FOREIGN KEY (approved_by) REFERENCES user (id) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE oauth_grant');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
