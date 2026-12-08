<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add telefono and nif_cif to cliente table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cliente ADD telefono VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE cliente ADD nif_cif VARCHAR(20) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
    }
}
