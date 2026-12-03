<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Rattrape l'écart entre la migration initiale et les entités, sans perte de données :
 * - table `user` renommée en `users` (ORM\Table(name: 'users')), + roles, reset_token, reset_token_expire_at, e-mail unique ;
 * - colonne `booking.star_at` (faute de frappe) renommée en `start_at`, + colonne `service`.
 *
 * Écrite à la main : la migration générée par doctrine:migrations:diff supprimait deux fois
 * la clé étrangère FK_E00CEDDEA76ED395 et échouait.
 */
final class Version20261125163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sync schema with entities: user -> users, booking.star_at -> start_at, missing columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDEA76ED395');

        // users
        $this->addSql('RENAME TABLE `user` TO users');
        $this->addSql("ALTER TABLE users ADD roles JSON DEFAULT NULL, ADD reset_token VARCHAR(255) DEFAULT NULL, ADD reset_token_expire_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'");
        $this->addSql(<<<'SQL'
            UPDATE users SET roles = '["ROLE_CUSTOMER"]' WHERE roles IS NULL
        SQL);
        $this->addSql('ALTER TABLE users MODIFY roles JSON NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');

        // booking
        $this->addSql("ALTER TABLE booking CHANGE star_at start_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'");
        // Réservations existantes : service par défaut "recording", puis plus de valeur par défaut (comme l'entité)
        $this->addSql("ALTER TABLE booking ADD service VARCHAR(255) NOT NULL DEFAULT 'recording'");
        $this->addSql('ALTER TABLE booking ALTER service DROP DEFAULT');

        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDEA76ED395');

        $this->addSql('ALTER TABLE booking DROP service');
        $this->addSql("ALTER TABLE booking CHANGE start_at star_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'");

        $this->addSql('DROP INDEX UNIQ_1483A5E9E7927C74 ON users');
        $this->addSql('ALTER TABLE users DROP roles, DROP reset_token, DROP reset_token_expire_at');
        $this->addSql('RENAME TABLE users TO `user`');

        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
    }
}
