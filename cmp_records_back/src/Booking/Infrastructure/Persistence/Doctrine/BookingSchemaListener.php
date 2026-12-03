<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

/**
 * L'agrégat Booking référence son client par un UserId (pas d'association Doctrine vers User) :
 * on déclare ici la clé étrangère booking.user_id -> users.id pour que le schéma généré
 * (tests, doctrine:schema:validate, migrations:diff) garde la contrainte existante.
 */
#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class BookingSchemaListener
{
    public const FOREIGN_KEY = 'FK_E00CEDDEA76ED395';

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();
        if (!$schema->hasTable('booking') || !$schema->hasTable('users')) {
            return;
        }

        $booking = $schema->getTable('booking');
        if (!$booking->hasForeignKey(self::FOREIGN_KEY)) {
            $booking->addForeignKeyConstraint('users', ['user_id'], ['id'], [], self::FOREIGN_KEY);
        }
    }
}
