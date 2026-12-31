<?php

namespace App\Booking\Application\Command\CreateBookingByAdmin;

use App\Booking\Application\Command\CreateBooking\BookingCreated;
use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\CustomerDirectoryInterface;
use App\Booking\Application\Service\BookingSlotReservation;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Exception\BookingCustomerNotFoundException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

/**
 * Saisie manuelle d'une réservation par le studio (téléphone, comptoir…), pour un client existant.
 *
 * Mêmes règles et même ordre que CreateBookingHandler (tout avant le verrou, 400) : client inconnu ou supprimé
 * (404), service inconnu, créneau passé, service désactivé, durée minimale, puis BookableSlotPolicy ; ensuite
 * chevauchement et insertion sous le verrou (409). Seule différence possible : la dérogation explicite aux horaires
 * de la semaine type ($overrideOpeningHours), qui ne lève ni la grille, ni minuit, ni les fermetures exceptionnelles,
 * ni le chevauchement.
 *
 * La réservation est CONFIRMED d'emblée, origine « admin », sans paiement en ligne : l'acompte éventuel (calculé
 * comme sur le site) est à régler au studio. E-mail de confirmation envoyé au client hors verrou.
 */
final class CreateBookingByAdminHandler
{
    public function __construct(
        private readonly CustomerDirectoryInterface $customers,
        private readonly ServiceRepositoryInterface $services,
        private readonly BookingSlotReservation $slots,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    /**
     * @throws BookingCustomerNotFoundException client inexistant ou compte supprimé
     * @throws InvalidBookingException          créneau invalide ou passé
     * @throws ServiceNotBookableException      service inconnu, désactivé ou séance plus courte que sa durée minimale
     * @throws SlotNotBookableException         hors grille, minuit, hors horaires (sans dérogation), fermeture
     * @throws SlotAlreadyTakenException        chevauchement avec une réservation non annulée (même avec dérogation)
     * @throws BookingSlotLockUnavailableException verrou non obtenu à temps
     */
    public function __invoke(CreateBookingByAdminCommand $command): BookingCreated
    {
        if (!$this->customers->isActiveCustomer($command->customerId)) {
            throw new BookingCustomerNotFoundException($command->customerId->toInt());
        }

        $slot = TimeSlot::create($command->startAt, $command->endAt);
        $service = $this->services->findBySlug($command->serviceSlug)
            ?? throw ServiceNotBookableException::unknown($command->serviceSlug);

        $booking = Booking::recordByStudio($command->customerId, $slot, $service);
        $this->slots->assertBookable($slot, $command->overrideOpeningHours);
        $this->slots->reserve($booking);

        // Hors verrou : l'envoi de l'e-mail ne doit pas bloquer les autres réservations
        $this->notifier->bookingConfirmed($booking);

        return new BookingCreated($booking->getId(), (int) $booking->getNumber(), $booking->getPrice()?->cents(), $booking->getStatus());
    }
}
