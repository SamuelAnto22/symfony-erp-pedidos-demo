<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206224633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE incidencias (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, tipo VARCHAR(50) NOT NULL, estado VARCHAR(20) NOT NULL, importe_reembolso NUMERIC(10, 2) DEFAULT NULL, observaciones CLOB DEFAULT NULL, fecha_creacion DATETIME NOT NULL, pedido_id INTEGER NOT NULL, CONSTRAINT FK_FFC7C6724854653A FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_FFC7C6724854653A ON incidencias (pedido_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE incidencias');
    }
}
