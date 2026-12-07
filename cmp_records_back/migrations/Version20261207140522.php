<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Suppression du compte par le client (DELETE /api/me) : date de suppression du compte anonymisé.
 * Additive, aucune donnée supprimée ni convertie : tous les comptes existants restent actifs (deleted_at = NULL).
 * Choix de l'anonymisation (ligne users conservée) plutôt que d'une suppression réelle : la clé étrangère
 * booking.user_id -> users.id reste NOT NULL et inchangée, les réservations passées gardent leur client
 * (anonymisé) et les statistiques (nouveaux clients par users.created_at) ne changent pas rétroactivement.
 */
final class Version20261207140522 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add users.deleted_at (account deleted and anonymised by the customer, NULL = active)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD deleted_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE users DROP deleted_at
        SQL);
    }
}
