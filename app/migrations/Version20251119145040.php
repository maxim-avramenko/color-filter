<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251119145040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE product ALTER color_hex DROP NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_l DROP NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_a DROP NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_b DROP NOT NULL');
        $this->addSql('ALTER TABLE product ALTER updated_at DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE product ALTER color_hex SET NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_l SET NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_a SET NOT NULL');
        $this->addSql('ALTER TABLE product ALTER color_b SET NOT NULL');
        $this->addSql('ALTER TABLE product ALTER updated_at SET NOT NULL');
    }
}
