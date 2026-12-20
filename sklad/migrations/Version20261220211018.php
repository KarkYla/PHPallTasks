<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220211018 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создаёт таблицы товаров и складов и добавляет три склада.';
    }

    public function up(Schema $schema): void
    {
        // Сначала нужно создать таблицу, на которую ссылаются товары.
        $this->addSql('CREATE TABLE warehouse (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name VARCHAR(120) NOT NULL,
            address VARCHAR(255) NOT NULL
        )');

        $this->addSql('CREATE TABLE product (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name VARCHAR(120) NOT NULL,
            description CLOB NOT NULL,
            price NUMERIC(10, 2) NOT NULL,
            weight NUMERIC(10, 3) NOT NULL,
            warehouse_id INTEGER NOT NULL,
            FOREIGN KEY (warehouse_id) REFERENCES warehouse (id)
        )');

        $this->addSql('CREATE INDEX IDX_D34A04AD5080ECDE ON product (warehouse_id)');

        // Склады появятся в форме сразу после запуска миграции.
        $this->addSql("INSERT INTO warehouse (name, address) VALUES
            ('Северный склад', 'Складская улица, 4'),
            ('Центральный склад', 'Промышленная улица, 10'),
            ('Южный склад', 'Транспортная улица, 7')");
    }

    public function down(Schema $schema): void
    {
        // При откате сначала убираем товары с их ссылками на склады.
        $this->addSql('DROP TABLE product');
        $this->addSql('DROP TABLE warehouse');
    }
}
