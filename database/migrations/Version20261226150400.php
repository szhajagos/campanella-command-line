<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226150400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Passwords, kept apart from the users so that they never get into the command log';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE user_password (
                user_id INT UNSIGNED NOT NULL PRIMARY KEY,
                hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                changed_at DATETIME NOT NULL,
                CONSTRAINT user_password_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_password');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
