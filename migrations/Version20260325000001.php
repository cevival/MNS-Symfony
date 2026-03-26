<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260325000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add status column to offer table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE offer ADD status VARCHAR(50) NOT NULL DEFAULT 'draft'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE offer DROP COLUMN status');
    }
}
