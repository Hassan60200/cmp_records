<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cycle de vie des réservations : statut (pending / confirmed / cancelled) et date d'annulation.
 * Additive, aucune donnée supprimée : les réservations existantes passent à "confirmed" (le défaut temporaire
 * remplit les lignes existantes puis est retiré, pour que le schéma corresponde au mapping Doctrine) ;
 * cancelled_at reste NULL.
 */
final class Version20261205122613 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add booking.status (existing bookings: confirmed) and booking.cancelled_at';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE booking ADD status VARCHAR(20) NOT NULL DEFAULT 'confirmed', ADD cancelled_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE booking ALTER status DROP DEFAULT
        SQL);
    }

    public function down(Schema $schema): void
    {
        // Attention : le statut et la date d'annulation sont perdus ; les réservations annulées redeviennent
        // indiscernables des autres (et leurs créneaux occupés).
        $this->addSql(<<<'SQL'
            ALTER TABLE booking DROP status, DROP cancelled_at
        SQL);
    }
}
