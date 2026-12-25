<?php

declare(strict_types=1);

namespace Campanella\Tests\Fixtures\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260101000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE example (id INT PRIMARY KEY, name VARCHAR(5) NOT NULL)');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
