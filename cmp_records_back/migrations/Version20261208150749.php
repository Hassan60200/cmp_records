<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Acompte en ligne (Stripe Checkout) : table `payment` (contexte Booking, agrégat Payment).
 *
 * up (additif, aucune donnée existante modifiée) : table `payment`, clé primaire UUID v4 BINARY(16), une ligne au plus
 * par réservation (`booking_id` unique, clé étrangère vers `booking.uuid`, déclarée par BookingSchemaListener),
 * montant en centimes, statut (pending / paid / refunded / expired), identifiants Stripe (session Checkout unique,
 * PaymentIntent, remboursement), dates. Les réservations existantes n'ont pas de paiement. Le statut `pending` de
 * `booking.status` existait déjà (VARCHAR(20)) : aucune modification de `booking`.
 *
 * down : supprime la table `payment` et donc l'historique des paiements (montants et identifiants Stripe, toujours
 * consultables dans le tableau de bord Stripe). Les réservations restent ; celles encore `pending` devront être
 * confirmées ou annulées à la main.
 */
final class Version20261208150749 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create payment (booking deposits paid with Stripe Checkout)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE payment (id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', booking_id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', amount_cents INT NOT NULL, status VARCHAR(20) NOT NULL, checkout_session_id VARCHAR(255) DEFAULT NULL, provider_payment_id VARCHAR(255) DEFAULT NULL, provider_refund_id VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', expires_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', paid_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', refunded_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', expired_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_PAYMENT_STATUS_EXPIRES (status, expires_at), UNIQUE INDEX UNIQ_PAYMENT_BOOKING (booking_id), UNIQUE INDEX UNIQ_PAYMENT_CHECKOUT_SESSION (checkout_session_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE payment ADD CONSTRAINT FK_PAYMENT_BOOKING FOREIGN KEY (booking_id) REFERENCES booking (uuid)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE payment DROP FOREIGN KEY FK_PAYMENT_BOOKING
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE payment
        SQL);
    }
}
