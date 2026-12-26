<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226170200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Commands of AI users that wait for approval';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE proposal (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL,
                commands MEDIUMTEXT NOT NULL,
                note VARCHAR(1000) NOT NULL,
                preview MEDIUMTEXT NOT NULL,
                status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'pending',
                decided_at DATETIME DEFAULT NULL,
                decided_by VARCHAR(64) DEFAULT NULL,
                answer VARCHAR(1000) NOT NULL DEFAULT '',
                KEY proposal_status (status, id),
                CONSTRAINT proposal_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE proposal');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
