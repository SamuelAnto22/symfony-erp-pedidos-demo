<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add transportista and codigo_seguimiento to pedidos table, and create notificaciones table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE pedidos ADD transportista VARCHAR(50) DEFAULT NULL, ADD codigo_seguimiento VARCHAR(100) DEFAULT NULL');
        $this->addSql('CREATE TABLE notificaciones (id INT AUTO_INCREMENT NOT NULL, pedido_id INT NOT NULL, tipo VARCHAR(50) NOT NULL, mensaje LONGTEXT NOT NULL, fecha_creacion DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_1E112E5583EC4E85 (pedido_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE notificaciones ADD CONSTRAINT FK_1E112E5583EC4E85 FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notificaciones DROP FOREIGN KEY FK_1E112E5583EC4E85');
        $this->addSql('DROP TABLE notificaciones');
        $this->addSql('ALTER TABLE pedidos DROP transportista, DROP codigo_seguimiento');
    }
}
