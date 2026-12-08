<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206221641 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE facturas (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, numero VARCHAR(50) NOT NULL, base_imponible NUMERIC(10, 2) NOT NULL, iva NUMERIC(10, 2) NOT NULL, total NUMERIC(10, 2) NOT NULL, fecha_emision DATETIME NOT NULL, estado_pago VARCHAR(20) NOT NULL, pedido_id INTEGER NOT NULL, CONSTRAINT FK_622B9C0F4854653A FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_622B9C0FF55AE19E ON facturas (numero)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_622B9C0F4854653A ON facturas (pedido_id)');
        $this->addSql('CREATE TABLE lineas_pedido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, cantidad INTEGER NOT NULL, precio_unitario NUMERIC(10, 2) NOT NULL, subtotal NUMERIC(10, 2) NOT NULL, pedido_id INTEGER NOT NULL, producto_id INTEGER NOT NULL, CONSTRAINT FK_D2DE2C134854653A FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_D2DE2C137645698E FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D2DE2C134854653A ON lineas_pedido (pedido_id)');
        $this->addSql('CREATE INDEX IDX_D2DE2C137645698E ON lineas_pedido (producto_id)');
        $this->addSql('CREATE TABLE pedidos (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, referencia VARCHAR(50) NOT NULL, canal VARCHAR(30) NOT NULL, estado VARCHAR(20) NOT NULL, total NUMERIC(10, 2) NOT NULL, fecha_creacion DATETIME NOT NULL, cliente_id INTEGER NOT NULL, CONSTRAINT FK_6716CCAADE734E51 FOREIGN KEY (cliente_id) REFERENCES cliente (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6716CCAAC01213D8 ON pedidos (referencia)');
        $this->addSql('CREATE INDEX IDX_6716CCAADE734E51 ON pedidos (cliente_id)');
        $this->addSql('CREATE TABLE productos (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sku VARCHAR(50) NOT NULL, nombre VARCHAR(150) NOT NULL, precio_unitario NUMERIC(10, 2) NOT NULL, stock_actual INTEGER NOT NULL, stock_minimo INTEGER NOT NULL, activo BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_767490E6F9038C4 ON productos (sku)');
        $this->addSql('DROP TABLE pedido');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pedido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, referencia VARCHAR(50) NOT NULL COLLATE "BINARY", estado VARCHAR(20) NOT NULL COLLATE "BINARY", total NUMERIC(10, 2) NOT NULL, fecha_creacion DATETIME NOT NULL, cliente_id INTEGER NOT NULL, CONSTRAINT FK_C4EC16CEDE734E51 FOREIGN KEY (cliente_id) REFERENCES cliente (id) ON UPDATE NO ACTION ON DELETE NO ACTION NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C4EC16CEDE734E51 ON pedido (cliente_id)');
        $this->addSql('DROP TABLE facturas');
        $this->addSql('DROP TABLE lineas_pedido');
        $this->addSql('DROP TABLE pedidos');
        $this->addSql('DROP TABLE productos');
    }
}
