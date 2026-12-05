<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Date d'inscription des utilisateurs (statistiques admin : « nouveaux clients »).
 * Additive, aucune donnée supprimée ni convertie : les comptes existants gardent created_at = NULL (date
 * d'inscription inconnue, aucune valeur inventée) et ne sont donc jamais comptés comme nouveaux clients.
 * Comme les autres DATETIME écrits par l'application, la valeur est stockée sans fuseau, dans le fuseau PHP
 * par défaut (date.timezone, Europe/Paris sous Docker).
 */
final class Version20261205131405 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add users.created_at (registration date, NULL for existing accounts) and its index';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD created_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_USERS_CREATED_AT ON users (created_at)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_USERS_CREATED_AT ON users
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE users DROP created_at
        SQL);
    }
}
