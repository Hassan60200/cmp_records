<?php

namespace App\Booking\Application\Command\CreateStudioClosure;

use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Application\ReadModel\StudioClosureView;

/**
 * Résultat de CreateStudioClosure : la fermeture et les réservations confirmées qui tombent dessus
 * (non annulées : l'admin décide, et annule avec l'annulation admin s'il le souhaite).
 */
final class StudioClosureCreated
{
    /**
     * @param list<BookingView> $conflictingBookings avec le client renseigné, triées par début
     */
    public function __construct(
        public readonly StudioClosureView $closure,
        public readonly array $conflictingBookings,
    ) {}
}
