<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201104741 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Renomme is_closed en is_open et inverse les valeurs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE opening_hours CHANGE is_closed is_open TINYINT NOT NULL');
        $this->addSql('UPDATE opening_hours SET is_open = 1 - is_open');

        $this->addSql('ALTER TABLE opening_hours_exception CHANGE is_closed is_open TINYINT NOT NULL');
        $this->addSql('UPDATE opening_hours_exception SET is_open = 1 - is_open');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE opening_hours SET is_open = 1 - is_open');
        $this->addSql('ALTER TABLE opening_hours CHANGE is_open is_closed TINYINT NOT NULL');

        $this->addSql('UPDATE opening_hours_exception SET is_open = 1 - is_open');
        $this->addSql('ALTER TABLE opening_hours_exception CHANGE is_open is_closed TINYINT NOT NULL');
    }
}
