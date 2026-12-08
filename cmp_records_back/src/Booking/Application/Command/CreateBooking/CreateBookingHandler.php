<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

final class CreateBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly BookingSlotLockInterface $lock,
        private readonly OpeningHoursRepositoryInterface $openingHours,
        private readonly StudioClosureRepositoryInterface $closures,
        private readonly BookableSlotPolicy $policy,
        private readonly ServiceRepositoryInterface $services,
    ) {}

    /**
     * @throws InvalidBookingException si le créneau est invalide ou passé
     * @throws ServiceNotBookableException service inconnu, désactivé ou séance plus courte que sa durée minimale
     * @throws SlotNotBookableException hors grille de 30 min, hors horaires d'ouverture ou sur une fermeture
     * @throws SlotAlreadyTakenException si le créneau chevauche une réservation existante
     * @throws BookingSlotLockUnavailableException si le verrou n'a pas été obtenu à temps
     */
    public function __invoke(CreateBookingCommand $command): BookingCreated
    {
        $slot = TimeSlot::create($command->startAt, $command->endAt);
        $service = $this->services->findBySlug($command->serviceSlug)
            ?? throw ServiceNotBookableException::unknown($command->serviceSlug);

        // Créneau passé, service désactivé, durée minimale : refus en 400 avant le verrou ; le prix est figé ici
        $booking = Booking::create(
            userId: $command->userId,
            slot: $slot,
            service: $service,
        );

        // Horaires et fermetures : contrôlés avant le verrou (refus en 400, sans bloquer les autres réservations)
        $this->policy->assertBookable(
            $slot,
            $this->openingHours->get(),
            $this->closures->findOverlapping($slot->getStartAt(), $slot->getEndAt()),
        );

        // Contrôle de chevauchement et insertion sous verrou : deux demandes simultanées sur le même créneau
        // sont traitées l'une après l'autre, la seconde voit la première et reçoit SlotAlreadyTakenException.
        $this->lock->synchronized(function () use ($slot, $booking): void {
            if ($this->repository->isSlotTaken($slot)) {
                throw new SlotAlreadyTakenException();
            }

            $this->repository->save($booking);
        });

        // Hors verrou : l'envoi de l'e-mail ne doit pas bloquer les autres réservations
        $this->notifier->bookingConfirmed($booking);

        return new BookingCreated($booking->getId(), (int) $booking->getNumber(), $booking->getPrice()?->cents());
    }
}
