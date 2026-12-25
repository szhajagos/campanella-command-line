<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225210700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Commands of a script belong together';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE command_log
                ADD script_id BIGINT UNSIGNED DEFAULT NULL,
                ADD KEY command_log_script (script_id)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE command_log DROP KEY command_log_script, DROP script_id');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
