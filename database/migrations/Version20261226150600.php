<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226150600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Failed sign-ins, which slow down guessing';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE sign_in_attempt (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                attempted_at DATETIME NOT NULL,
                name VARCHAR(64) NOT NULL,
                network VARCHAR(45) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                KEY sign_in_attempt_name (name, attempted_at),
                KEY sign_in_attempt_network (network, attempted_at),
                KEY sign_in_attempt_time (attempted_at)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sign_in_attempt');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
