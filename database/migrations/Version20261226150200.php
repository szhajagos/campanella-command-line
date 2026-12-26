<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226150200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Permissions of the roles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE role_permission (
                role VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                permission VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                PRIMARY KEY (role, permission),
                CONSTRAINT role_permission_role FOREIGN KEY (role) REFERENCES role (name)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE role_permission');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
