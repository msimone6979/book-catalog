<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Personal photo of the users: name of the file in upload/profili/.
 */
final class Version20261221204000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Personal photo of the users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utente ADD foto VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utente DROP foto');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
