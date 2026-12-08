<?php

namespace App\Booking\Application\Command\CreateBooking;

use Symfony\Component\Uid\Uuid;

/**
 * Résultat de CreateBooking : l'identité de la réservation et son numéro attribué à l'enregistrement.
 */
final class BookingCreated
{
    public function __construct(
        public readonly Uuid $id,
        public readonly int $number,
        /** Prix figé de la séance en centimes TTC ; null si le service est sans tarif. */
        public readonly ?int $priceCents = null,
    ) {}
}
