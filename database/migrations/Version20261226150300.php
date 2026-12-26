<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226150300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Roles of the users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE user_role (
                user_id INT UNSIGNED NOT NULL,
                role VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                PRIMARY KEY (user_id, role),
                KEY user_role_role (role),
                CONSTRAINT user_role_user FOREIGN KEY (user_id) REFERENCES user (id),
                CONSTRAINT user_role_role FOREIGN KEY (role) REFERENCES role (name)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_role');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
