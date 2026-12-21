<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Wish list per user: the shared articolo.isWish flag becomes the desiderio
 * table, and articolo.inCatalogo tells what is in the shared catalog.
 */
final class Version20261221201500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Wish list per user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE desiderio (id INT AUTO_INCREMENT NOT NULL, utente_id SMALLINT NOT NULL, articolo_id INT NOT NULL, INDEX IDX_D3FB38586FD5D2A (utente_id), INDEX IDX_D3FB38588FF10E34 (articolo_id), UNIQUE INDEX uniq_desiderio_utente_articolo (utente_id, articolo_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE desiderio ADD CONSTRAINT FK_D3FB38586FD5D2A FOREIGN KEY (utente_id) REFERENCES utente (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE desiderio ADD CONSTRAINT FK_D3FB38588FF10E34 FOREIGN KEY (articolo_id) REFERENCES articolo (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE articolo ADD inCatalogo TINYINT(1) DEFAULT 1 NOT NULL');
        // The list was shared: every user keeps what they saw in it
        $this->addSql('INSERT INTO desiderio (utente_id, articolo_id) SELECT u.id, a.id FROM utente u CROSS JOIN articolo a WHERE a.isWish = 1');
        // Without users nobody wishes the article, so it stays visible in the catalog
        $this->addSql('UPDATE articolo SET inCatalogo = 0 WHERE id IN (SELECT articolo_id FROM desiderio)');
        $this->addSql('ALTER TABLE articolo DROP isWish');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE articolo ADD isWish TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql('UPDATE articolo SET isWish = NOT inCatalogo');
        $this->addSql('ALTER TABLE articolo DROP inCatalogo');
        $this->addSql('DROP TABLE desiderio');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
