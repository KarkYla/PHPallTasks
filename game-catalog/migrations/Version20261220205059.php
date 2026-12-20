<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220205059 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создаёт каталог игр и заполняет списки жанров и студий.';
    }

    public function up(Schema $schema): void
    {
        // Сначала создаём таблицы жанров и студий.
        $this->addSql('CREATE TABLE genre (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name VARCHAR(80) NOT NULL
        )');

        $this->addSql('CREATE TABLE studio (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name VARCHAR(80) NOT NULL
        )');

        // Игра хранит номера своего жанра и студии.
        $this->addSql('CREATE TABLE game (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            title VARCHAR(120) NOT NULL,
            release_year INTEGER NOT NULL,
            cover_filename VARCHAR(100) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            genre_id INTEGER NOT NULL,
            studio_id INTEGER NOT NULL,
            FOREIGN KEY (genre_id) REFERENCES genre (id),
            FOREIGN KEY (studio_id) REFERENCES studio (id)
        )');

        $this->addSql('CREATE INDEX IDX_232B318C4296D31F ON game (genre_id)');
        $this->addSql('CREATE INDEX IDX_232B318C446F285F ON game (studio_id)');

        // Эти записи сразу доступны в выпадающих списках формы.
        $this->addSql("INSERT INTO genre (name) VALUES
            ('Приключения'),
            ('Ролевая игра'),
            ('Головоломка'),
            ('Стратегия'),
            ('Платформер')");

        $this->addSql("INSERT INTO studio (name) VALUES
            ('Valve'),
            ('Mojang Studios'),
            ('Nintendo'),
            ('CD Projekt Red'),
            ('Supergiant Games'),
            ('Другая студия')");
    }

    public function down(Schema $schema): void
    {
        // При откате сначала удаляем таблицу, которая ссылается на справочники.
        $this->addSql('DROP TABLE game');
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP TABLE studio');
    }
}
