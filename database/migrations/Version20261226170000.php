<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'AI users: how freely they act, and their hourly limit';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE user
                ADD ai_mode VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
                ADD ai_limit SMALLINT UNSIGNED DEFAULT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP ai_mode, DROP ai_limit');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
