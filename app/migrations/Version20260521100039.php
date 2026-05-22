<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260521100039 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unique index and search index on ozon_users.order_id';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX uniq_ozon_users_order_id ON ozon_users (order_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_ozon_users_order_id');
    }
}
