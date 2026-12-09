<?php

namespace App\Booking\Application\Command\AnnotateBooking;

use Symfony\Component\Uid\Uuid;

final class AnnotateBookingCommand
{
    public function __construct(
        public readonly Uuid $bookingId,
        /** Nouvelle note ; null, vide ou faite d'espaces : effacement. */
        public readonly ?string $note,
    ) {}
}
