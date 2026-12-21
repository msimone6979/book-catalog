<?php

declare(strict_types=1);

namespace Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * "Film" module: film table, joined to articolo (Class Table Inheritance).
 */
final class Version20261221172357 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Film article type';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE film (id INT NOT NULL, casa_produzione_id INT DEFAULT NULL, durata SMALLINT DEFAULT NULL, supporto VARCHAR(20) DEFAULT NULL, paese VARCHAR(255) DEFAULT NULL, INDEX IDX_8244BE22589668E6 (casa_produzione_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE film ADD CONSTRAINT FK_8244BE22589668E6 FOREIGN KEY (casa_produzione_id) REFERENCES azienda (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE film ADD CONSTRAINT FK_8244BE22BF396750 FOREIGN KEY (id) REFERENCES articolo (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE film DROP FOREIGN KEY FK_8244BE22589668E6');
        $this->addSql('ALTER TABLE film DROP FOREIGN KEY FK_8244BE22BF396750');
        $this->addSql('DROP TABLE film');
        // The common data of the films would be left without a type table
        // (their people links go away with ON DELETE CASCADE)
        $this->addSql("DELETE FROM articolo WHERE tipo = 'film'");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
