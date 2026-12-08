<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Acompte en ligne : URL de la page de paiement Stripe Checkout (`payment.checkout_url`), renvoyée au client par
 * GET /api/bookings/user/{id} et GET /api/bookings/{id} tant que le paiement est en attente et non échu.
 *
 * up (additif) : colonne nullable ; les paiements existants restent sans URL (pas de lien de reprise affiché).
 * Migration séparée plutôt qu'une modification de Version20261208150749 : celle-ci a déjà pu être jouée sur des
 * bases de développement, qui n'auraient alors jamais reçu la colonne.
 *
 * down : supprime la colonne (les URL perdues ne servent plus après l'échéance du paiement, 24 h au plus).
 */
final class Version20261208153857 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add payment.checkout_url (Stripe Checkout page URL, shown to the customer while the deposit is payable)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE payment ADD checkout_url VARCHAR(2048) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE payment DROP checkout_url
        SQL);
    }
}
