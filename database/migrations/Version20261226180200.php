<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226180200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Keys of news sources';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE source_key (
                source VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                value VARCHAR(500) NOT NULL,
                host VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                CONSTRAINT source_key_source FOREIGN KEY (source) REFERENCES source (name) ON DELETE CASCADE
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_uca1400_ai_ci
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE source_key');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
