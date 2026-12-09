<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Planning admin : origine de la réservation et note interne du studio.
 *
 * up (additif, aucune donnée modifiée ni supprimée) :
 * - `booking.origin` VARCHAR(20) NOT NULL DEFAULT 'website' (BookingOrigin : website = réservée sur le site,
 *   admin = saisie par le studio) : la valeur par défaut remplit toutes les lignes existantes (toutes réservées sur
 *   le site) et reste déclarée dans le mapping (insertions SQL directes) ;
 * - `booking.internal_note` VARCHAR(1000) NULL (note interne du studio, jamais exposée au client).
 * Pas de colonne « acompte à régler au studio » : il se déduit de l'origine admin et du prix figé (DepositPolicy).
 *
 * down : supprime les deux colonnes (les notes internes et l'origine des saisies admin sont perdues).
 */
final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add booking.origin (website / admin, default website) and booking.internal_note (admin-only note)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE booking ADD origin VARCHAR(20) DEFAULT 'website' NOT NULL, ADD internal_note VARCHAR(1000) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE booking DROP origin, DROP internal_note
        SQL);
    }
}
