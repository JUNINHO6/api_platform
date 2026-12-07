<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201121513 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée les tables media, boisson, app_user, commande et commande_boisson.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE media (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, chemin VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE TABLE app_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(32) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_email ON app_user (email)');
        $this->addSql('CREATE TABLE boisson (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, prix NUMERIC(10, 2) NOT NULL, photo_id INTEGER NOT NULL, CONSTRAINT FK_8B97C84D7E9E4C8C FOREIGN KEY (photo_id) REFERENCES media (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8B97C84D6C6E55B5 ON boisson (nom)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8B97C84D7E9E4C8C ON boisson (photo_id)');
        $this->addSql('CREATE TABLE commande (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, numero_table INTEGER NOT NULL, statut VARCHAR(32) NOT NULL, date_paiement DATETIME DEFAULT NULL, serveur_id INTEGER NOT NULL, barman_id INTEGER DEFAULT NULL, CONSTRAINT FK_6EEAA67DB8F06499 FOREIGN KEY (serveur_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_6EEAA67DA1EB02C0 FOREIGN KEY (barman_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX idx_commande_statut ON commande (statut)');
        $this->addSql('CREATE INDEX idx_commande_created_at ON commande (created_at)');
        $this->addSql('CREATE INDEX IDX_6EEAA67DB8F06499 ON commande (serveur_id)');
        $this->addSql('CREATE INDEX IDX_6EEAA67DA1EB02C0 ON commande (barman_id)');
        $this->addSql('CREATE TABLE commande_boisson (commande_id INTEGER NOT NULL, boisson_id INTEGER NOT NULL, PRIMARY KEY (commande_id, boisson_id), CONSTRAINT FK_7D2CBAED82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_7D2CBAED734B8089 FOREIGN KEY (boisson_id) REFERENCES boisson (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_7D2CBAED82EA2E54 ON commande_boisson (commande_id)');
        $this->addSql('CREATE INDEX IDX_7D2CBAED734B8089 ON commande_boisson (boisson_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE commande_boisson');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE boisson');
        $this->addSql('DROP TABLE media');
        $this->addSql('DROP TABLE app_user');
    }
}
