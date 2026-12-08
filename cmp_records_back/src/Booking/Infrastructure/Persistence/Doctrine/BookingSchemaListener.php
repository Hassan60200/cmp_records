<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

/**
 * L'agrégat Booking référence son client par un UserId et son service par un Uuid (pas d'association Doctrine) :
 * on déclare ici, pour que le schéma généré (tests, doctrine:schema:validate, migrations:diff) corresponde à la base :
 * - la clé étrangère booking.user_id -> users.id ;
 * - la clé étrangère booking.service_id -> service.id ;
 * - la clé étrangère payment.booking_id -> booking.uuid (identité de la réservation, unique ; l'agrégat Payment
 *   référence sa réservation par son Uuid) ;
 * - l'ancienne colonne booking.service (slug du service, VARCHAR(255), devenue nullable et plus écrite par
 *   l'application), conservée par Version20261208120000 pour un retour arrière sans perte. À supprimer par une
 *   migration ultérieure (et à retirer d'ici) une fois la nouvelle version validée en production.
 */
#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class BookingSchemaListener
{
    public const FOREIGN_KEY = 'FK_E00CEDDEA76ED395';
    public const SERVICE_FOREIGN_KEY = 'FK_BOOKING_SERVICE';
    public const LEGACY_SERVICE_COLUMN = 'service';
    public const PAYMENT_BOOKING_FOREIGN_KEY = 'FK_PAYMENT_BOOKING';

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();
        if (!$schema->hasTable('booking')) {
            return;
        }

        $booking = $schema->getTable('booking');
        if ($schema->hasTable('users') && !$booking->hasForeignKey(self::FOREIGN_KEY)) {
            $booking->addForeignKeyConstraint('users', ['user_id'], ['id'], [], self::FOREIGN_KEY);
        }
        if ($schema->hasTable('service') && !$booking->hasForeignKey(self::SERVICE_FOREIGN_KEY)) {
            $booking->addForeignKeyConstraint('service', ['service_id'], ['id'], [], self::SERVICE_FOREIGN_KEY);
        }
        if (!$booking->hasColumn(self::LEGACY_SERVICE_COLUMN)) {
            $booking->addColumn(self::LEGACY_SERVICE_COLUMN, Types::STRING, ['length' => 255, 'notnull' => false]);
        }
        if ($schema->hasTable('payment')) {
            $payment = $schema->getTable('payment');
            if (!$payment->hasForeignKey(self::PAYMENT_BOOKING_FOREIGN_KEY)) {
                $payment->addForeignKeyConstraint('booking', ['booking_id'], ['uuid'], [], self::PAYMENT_BOOKING_FOREIGN_KEY);
            }
        }
    }
}
