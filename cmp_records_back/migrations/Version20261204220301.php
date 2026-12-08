<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Rappel de la veille : date d'envoi du rappel sur chaque réservation (additive, colonne nullable :
 * les réservations existantes n'ont pas encore reçu de rappel, aucune donnée touchée).
 */
final class Version20261204220301 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add booking.reminder_sent_at (day-before reminder e-mail)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE booking ADD reminder_sent_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE booking DROP reminder_sent_at
        SQL);
    }
}
