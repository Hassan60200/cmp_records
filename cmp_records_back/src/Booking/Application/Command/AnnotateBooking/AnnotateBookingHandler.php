<?php

namespace App\Booking\Application\Command\AnnotateBooking;

use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\InvalidInternalNoteException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\InternalNote;

/**
 * Note interne du studio sur une réservation (quel que soit son statut). Renvoie la note enregistrée (null si effacée).
 */
final class AnnotateBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
    ) {}

    /**
     * @throws BookingNotFoundException     réservation inconnue
     * @throws InvalidInternalNoteException note de plus de 1000 caractères
     */
    public function __invoke(AnnotateBookingCommand $command): ?string
    {
        $booking = $this->bookings->findById($command->bookingId) ?? throw new BookingNotFoundException();

        $booking->annotate(InternalNote::fromNullable($command->note));
        $this->bookings->save($booking);

        return $booking->getInternalNote()?->toString();
    }
}
