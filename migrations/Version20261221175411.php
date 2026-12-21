<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * "Musica" module: album table, joined to articolo (Class Table Inheritance).
 */
final class Version20261221175411 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Album article type';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE album (id INT NOT NULL, etichetta_id INT DEFAULT NULL, tracce SMALLINT DEFAULT NULL, durata SMALLINT DEFAULT NULL, supporto VARCHAR(20) DEFAULT NULL, INDEX IDX_39986E439138330D (etichetta_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE album ADD CONSTRAINT FK_39986E439138330D FOREIGN KEY (etichetta_id) REFERENCES azienda (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE album ADD CONSTRAINT FK_39986E43BF396750 FOREIGN KEY (id) REFERENCES articolo (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE album DROP FOREIGN KEY FK_39986E439138330D');
        $this->addSql('ALTER TABLE album DROP FOREIGN KEY FK_39986E43BF396750');
        $this->addSql('DROP TABLE album');
        // The common data of the albums would be left without a type table
        // (their people links go away with ON DELETE CASCADE)
        $this->addSql("DELETE FROM articolo WHERE tipo = 'album'");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
