<?php

declare(strict_types=1);

namespace Campanella\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226150700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The command log remembers the user, even after a rename';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE command_log
                ADD user_id INT UNSIGNED DEFAULT NULL AFTER actor
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE command_log DROP user_id');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
