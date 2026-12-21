<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Introduce the generic Articolo (Class Table Inheritance) and move the data:
 * - autore       -> persona
 * - casaEditrice -> azienda
 * - volume       -> articolo (common data) + volume (book data)
 * - volume.id_autore -> articolo_persona with role "autore"
 */
final class Version20261221165018 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Articolo base entity, Persona/Azienda, people with roles';
    }

    public function up(Schema $schema): void
    {
        // New tables
        $this->addSql('CREATE TABLE persona (id INT AUTO_INCREMENT NOT NULL, nome VARCHAR(255) NOT NULL, cognome VARCHAR(255) NOT NULL, note LONGTEXT DEFAULT NULL, nazionalita VARCHAR(255) DEFAULT NULL, UNIQUE INDEX uniq_persona_nome_cognome (nome, cognome), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE azienda (id INT AUTO_INCREMENT NOT NULL, denominazione VARCHAR(255) NOT NULL, nazione VARCHAR(255) DEFAULT NULL, url VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_FBA3BDC2594926B1 (denominazione), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE articolo (id INT AUTO_INCREMENT NOT NULL, titolo VARCHAR(255) NOT NULL, sottotitolo VARCHAR(255) DEFAULT NULL, descrizione LONGTEXT DEFAULT NULL, genere VARCHAR(255) DEFAULT NULL, immagine VARCHAR(255) DEFAULT NULL, prezzo DOUBLE PRECISION DEFAULT \'0\', anno SMALLINT DEFAULT NULL, lingua VARCHAR(255) DEFAULT NULL, completato TINYINT(1) DEFAULT 0 NOT NULL, isWish TINYINT(1) DEFAULT 0 NOT NULL, tipo VARCHAR(20) NOT NULL, UNIQUE INDEX uniq_articolo_tipo_titolo (tipo, titolo), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE articolo_persona (id INT AUTO_INCREMENT NOT NULL, articolo_id INT NOT NULL, persona_id INT NOT NULL, ruolo VARCHAR(30) NOT NULL, ordine SMALLINT DEFAULT 0 NOT NULL, INDEX IDX_3B832E948FF10E34 (articolo_id), INDEX IDX_3B832E94F5F88DB9 (persona_id), UNIQUE INDEX uniq_articolo_persona_ruolo (articolo_id, persona_id, ruolo), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Data
        $this->addSql('INSERT INTO persona (id, nome, cognome, note, nazionalita) SELECT id, nome, cognome, note, nazionalita FROM autore');
        $this->addSql('INSERT INTO azienda (id, denominazione, nazione, url) SELECT id, denominazione, nazione, url FROM casaEditrice');
        $this->addSql("INSERT INTO articolo (id, tipo, titolo, sottotitolo, descrizione, genere, immagine, prezzo, anno, lingua, completato, isWish) SELECT id, 'volume', titolo, sottotitolo, descrizione, genere, immagine, prezzo, anno, lingua, letto, isWish FROM volume");
        $this->addSql("INSERT INTO articolo_persona (articolo_id, persona_id, ruolo, ordine) SELECT id, id_autore, 'autore', 0 FROM volume WHERE id_autore IS NOT NULL");

        // Volume keeps only the book data
        $this->addSql('ALTER TABLE autore DROP FOREIGN KEY FK_C45F27968FD80EEA');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDE74FF3FB4');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDEE268927B');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDEF872060D');
        $this->addSql('DROP INDEX IDX_B99ACDDE74FF3FB4 ON volume');
        $this->addSql('DROP INDEX UNIQ_B99ACDDE6C018FC ON volume');
        $this->addSql('DROP INDEX IDX_B99ACDDEF872060D ON volume');
        $this->addSql('DROP INDEX IDX_B99ACDDEE268927B ON volume');
        $this->addSql('ALTER TABLE volume ADD casa_editrice_id INT DEFAULT NULL');
        $this->addSql('UPDATE volume SET casa_editrice_id = id_casa_editrice');
        $this->addSql('ALTER TABLE volume DROP id_utente, DROP id_autore, DROP id_casa_editrice, DROP titolo, DROP sottotitolo, DROP descrizione, DROP genere, DROP immagine, DROP prezzo, DROP letto, DROP anno, DROP lingua, DROP isWish, CHANGE id id INT NOT NULL, CHANGE pagine pagine SMALLINT DEFAULT NULL');

        $this->addSql('DROP TABLE autore');
        $this->addSql('DROP TABLE casaEditrice');

        // Foreign keys
        $this->addSql('ALTER TABLE articolo_persona ADD CONSTRAINT FK_3B832E948FF10E34 FOREIGN KEY (articolo_id) REFERENCES articolo (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE articolo_persona ADD CONSTRAINT FK_3B832E94F5F88DB9 FOREIGN KEY (persona_id) REFERENCES persona (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_B99ACDDE324003E8 ON volume (casa_editrice_id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDE324003E8 FOREIGN KEY (casa_editrice_id) REFERENCES azienda (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDEBF396750 FOREIGN KEY (id) REFERENCES articolo (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // Only one author per book and books only can be restored
        $this->addSql("DELETE FROM articolo WHERE tipo <> 'volume'");

        $this->addSql('CREATE TABLE autore (id SMALLINT AUTO_INCREMENT NOT NULL, volume_id SMALLINT DEFAULT NULL, nome VARCHAR(255) NOT NULL, cognome VARCHAR(255) NOT NULL, note LONGTEXT DEFAULT NULL, nazionalita VARCHAR(255) DEFAULT NULL, UNIQUE INDEX name_unique (nome, cognome), INDEX IDX_C45F27968FD80EEA (volume_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE casaEditrice (id SMALLINT AUTO_INCREMENT NOT NULL, denominazione VARCHAR(255) NOT NULL, nazione VARCHAR(255) DEFAULT NULL, url VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_2B3013FA594926B1 (denominazione), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('INSERT INTO autore (id, nome, cognome, note, nazionalita) SELECT id, nome, cognome, note, nazionalita FROM persona');
        $this->addSql('INSERT INTO casaEditrice (id, denominazione, nazione, url) SELECT id, denominazione, nazione, url FROM azienda');

        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDEBF396750');
        $this->addSql('ALTER TABLE volume DROP FOREIGN KEY FK_B99ACDDE324003E8');
        $this->addSql('DROP INDEX IDX_B99ACDDE324003E8 ON volume');
        $this->addSql("ALTER TABLE volume ADD id_utente SMALLINT DEFAULT NULL, ADD id_autore SMALLINT DEFAULT NULL, ADD id_casa_editrice SMALLINT DEFAULT NULL, ADD titolo VARCHAR(255) NOT NULL, ADD sottotitolo VARCHAR(255) DEFAULT NULL, ADD descrizione LONGTEXT DEFAULT NULL, ADD genere VARCHAR(255) NOT NULL, ADD immagine VARCHAR(255) DEFAULT NULL, ADD prezzo DOUBLE PRECISION DEFAULT '0', ADD letto TINYINT(1) DEFAULT 0 NOT NULL, ADD anno SMALLINT DEFAULT NULL, ADD lingua VARCHAR(255) DEFAULT NULL, ADD isWish TINYINT(1) DEFAULT 0 NOT NULL, CHANGE id id SMALLINT AUTO_INCREMENT NOT NULL, CHANGE pagine pagine SMALLINT DEFAULT 0");
        $this->addSql("UPDATE volume v JOIN articolo a ON a.id = v.id SET v.titolo = a.titolo, v.sottotitolo = a.sottotitolo, v.descrizione = a.descrizione, v.genere = COALESCE(a.genere, ''), v.immagine = a.immagine, v.prezzo = a.prezzo, v.letto = a.completato, v.anno = a.anno, v.lingua = a.lingua, v.isWish = a.isWish, v.id_casa_editrice = v.casa_editrice_id");
        $this->addSql("UPDATE volume v SET v.id_autore = (SELECT ap.persona_id FROM articolo_persona ap WHERE ap.articolo_id = v.id AND ap.ruolo = 'autore' ORDER BY ap.ordine LIMIT 1)");
        $this->addSql('ALTER TABLE volume DROP casa_editrice_id');

        $this->addSql('DROP TABLE articolo_persona');
        $this->addSql('DROP TABLE articolo');
        $this->addSql('DROP TABLE azienda');
        $this->addSql('DROP TABLE persona');

        $this->addSql('CREATE INDEX IDX_B99ACDDE74FF3FB4 ON volume (id_casa_editrice)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B99ACDDE6C018FC ON volume (titolo)');
        $this->addSql('CREATE INDEX IDX_B99ACDDEF872060D ON volume (id_utente)');
        $this->addSql('CREATE INDEX IDX_B99ACDDEE268927B ON volume (id_autore)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDEF872060D FOREIGN KEY (id_utente) REFERENCES utente (id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDE74FF3FB4 FOREIGN KEY (id_casa_editrice) REFERENCES casaEditrice (id)');
        $this->addSql('ALTER TABLE volume ADD CONSTRAINT FK_B99ACDDEE268927B FOREIGN KEY (id_autore) REFERENCES autore (id)');
        $this->addSql('ALTER TABLE autore ADD CONSTRAINT FK_C45F27968FD80EEA FOREIGN KEY (volume_id) REFERENCES volume (id)');
    }
}
