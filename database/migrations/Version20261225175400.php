<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225175400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Routes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE route (
                path VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                shape VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                layout VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                template VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                title VARCHAR(255) NOT NULL,
                UNIQUE KEY route_shape (shape),
                CONSTRAINT route_layout FOREIGN KEY (layout) REFERENCES layout (name)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE route');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
