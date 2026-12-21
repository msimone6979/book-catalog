<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial schema: utente, autore, casaEditrice, volume.
 */
final class Version20261221160705 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE autore (id SMALLINT AUTO_INCREMENT NOT NULL, volume_id SMALLINT DEFAULT NULL, nome VARCHAR(255) NOT NULL, cognome VARCHAR(255) NOT NULL, note LONGTEXT DEFAULT NULL, nazionalita VARCHAR(255) DEFAULT NULL, INDEX IDX_C45F27968FD80EEA (volume_id), UNIQUE INDEX name_unique (nome, cognome), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE casaEditrice (id SMALLINT AUTO_INCREMENT NOT NULL, denominazione VARCHAR(255) NOT NULL, nazione VARCHAR(255) DEFAULT NULL, url VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_2B3013FA594926B1 (denominazione), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE utente (id SMALLINT AUTO_INCREMENT NOT NULL, nome VARCHAR(255) NOT NULL, cognome VARCHAR(255) NOT NULL, username VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, livello SMALLINT DEFAULT 0 NOT NULL, dataPrimoAccesso DATETIME DEFAULT NULL, dataUltimoAccesso DATETIME DEFAULT NULL, dataUltimoAggiornamento DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_DE45B3E0F85E0677 (username), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE volume (id SMALLINT AUTO_INCREMENT NOT NULL, id_utente SMALLINT DEFAULT NULL, id_autore SMALLINT DEFAULT NULL, id_casa_editrice SMALLINT DEFAULT NULL, titolo VARCHAR(255) NOT NULL, sottotitolo VARCHAR(255) DEFAULT NULL, descrizione LONGTEXT DEFAULT NULL, genere VARCHAR(255) NOT NULL, immagine VARCHAR(255) DEFAULT NULL, prezzo DOUBLE PRECISION DEFAULT \'0\', letto TINYINT(1) DEFAULT 0 NOT NULL, formatoEbook TINYINT(1) DEFAULT 0 NOT NULL, formatoCartaceo TINYINT(1) DEFAULT 0 NOT NULL, anno SMALLINT DEFAULT NULL, pagine SMALLINT DEFAULT 0, lingua VARCHAR(255) DEFAULT NULL, isWish TINYINT(1) DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_B99ACDDE6C018FC (titolo), INDEX IDX_B99ACDDEF872060D (id_utente), INDEX IDX_B99ACDDEE268927B (id_autore), INDEX IDX_B99ACDDE74FF3FB4 (id_casa_editrice), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE autore ADD CONSTRAINT FK_C45F27968FD80EEA FOREIGN KEY (volume_id) REFERENCES volume (id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDEF872060D FOREIGN KEY (id_utente) REFERENCES utente (id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDEE268927B FOREIGN KEY (id_autore) REFERENCES autore (id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDE74FF3FB4 FOREIGN KEY (id_casa_editrice) REFERENCES casaEditrice (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE autore DROP FOREIGN KEY FK_C45F27968FD80EEA');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDEF872060D');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDEE268927B');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDE74FF3FB4');
        $this->addSql('DROP TABLE autore');
        $this->addSql('DROP TABLE casaEditrice');
        $this->addSql('DROP TABLE utente');
        $this->addSql('DROP TABLE volume');
    }
}
