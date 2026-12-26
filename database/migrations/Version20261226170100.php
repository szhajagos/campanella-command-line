<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226170100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Finds the latest commands of a user quickly, for the hourly limit';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE INDEX command_log_user ON command_log (user_id, executed_at)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX command_log_user ON command_log');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
