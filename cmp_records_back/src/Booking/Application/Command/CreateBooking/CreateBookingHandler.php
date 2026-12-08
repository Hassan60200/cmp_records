<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Application\Port\CheckoutSessionRequest;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\TimeSlot;

/**
 * Création d'une réservation.
 *
 * - Service sans acompte (sans tarif, ou acompte sous le minimum) : CONFIRMED, e-mail de confirmation, comme avant.
 * - Service avec prix : PENDING (créneau bloqué) et paiement d'acompte PENDING enregistrés ensemble sous le verrou,
 *   puis, hors verrou, ouverture de la session de paiement chez le prestataire ; l'URL est renvoyée au client.
 *   Si le prestataire échoue, la réservation et le paiement sont aussitôt annulés (créneau libéré) et
 *   PaymentGatewayException est levée (503). L'e-mail de confirmation part au paiement (webhook).
 */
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
        private readonly DepositPolicy $depositPolicy,
        private readonly PaymentRepositoryInterface $payments,
        private readonly PaymentGatewayInterface $gateway,
    ) {}

    /**
     * @throws InvalidBookingException si le créneau est invalide ou passé
     * @throws ServiceNotBookableException service inconnu, désactivé ou séance plus courte que sa durée minimale
     * @throws SlotNotBookableException hors grille de 30 min, hors horaires d'ouverture ou sur une fermeture
     * @throws SlotAlreadyTakenException si le créneau chevauche une réservation existante
     * @throws BookingSlotLockUnavailableException si le verrou n'a pas été obtenu à temps
     * @throws PaymentGatewayException si la session de paiement de l'acompte n'a pas pu être ouverte
     */
    public function __invoke(CreateBookingCommand $command): BookingCreated
    {
        $now = $command->now ?? new \DateTimeImmutable();
        $slot = TimeSlot::create($command->startAt, $command->endAt);
        $service = $this->services->findBySlug($command->serviceSlug)
            ?? throw ServiceNotBookableException::unknown($command->serviceSlug);

        // Créneau passé, service désactivé, durée minimale : refus en 400 avant le verrou ; le prix est figé ici,
        // et le statut (PENDING si un acompte est demandé) décidé par la politique d'acompte
        $booking = Booking::create(
            userId: $command->userId,
            slot: $slot,
            service: $service,
            depositPolicy: $this->depositPolicy,
        );

        // Horaires et fermetures : contrôlés avant le verrou (refus en 400, sans bloquer les autres réservations)
        $this->policy->assertBookable(
            $slot,
            $this->openingHours->get(),
            $this->closures->findOverlapping($slot->getStartAt(), $slot->getEndAt()),
        );

        $deposit = $booking->isAwaitingPayment() ? $this->depositPolicy->depositFor($booking->getPrice()) : null;
        $payment = null === $deposit
            ? null
            : Payment::requestDeposit($booking->getId(), $deposit, $now, $this->depositPolicy->paymentDeadline($now));

        // Contrôle de chevauchement et insertion sous verrou : deux demandes simultanées sur le même créneau
        // sont traitées l'une après l'autre, la seconde voit la première et reçoit SlotAlreadyTakenException.
        // Une réservation en attente d'acompte bloque le créneau comme une réservation confirmée.
        $this->lock->synchronized(function () use ($slot, $booking, $payment): void {
            if ($this->repository->isSlotTaken($slot)) {
                throw new SlotAlreadyTakenException();
            }

            $this->repository->save($booking);
            if (null !== $payment) {
                $this->payments->save($payment);
            }
        });

        if (null === $payment) {
            // Hors verrou : l'envoi de l'e-mail ne doit pas bloquer les autres réservations
            $this->notifier->bookingConfirmed($booking);

            return new BookingCreated($booking->getId(), (int) $booking->getNumber(), $booking->getPrice()?->cents(), $booking->getStatus());
        }

        // Hors verrou : appel réseau au prestataire de paiement
        try {
            $session = $this->gateway->createCheckoutSession(new CheckoutSessionRequest(
                $payment->getId(),
                $booking->getId(),
                (int) $booking->getNumber(),
                $payment->getAmount()->cents(),
                Money::CURRENCY,
                sprintf('Acompte %d %% - %s - réservation #%d', $this->depositPolicy->percent(), $service->getName(), $booking->getNumber()),
                $payment->getExpiresAt(),
            ));
        } catch (PaymentGatewayException $e) {
            // Paiement impossible : on ne garde pas un créneau bloqué pour rien
            $payment->expire($now);
            $booking->expireUnpaid($now);
            $this->payments->save($payment);
            $this->repository->save($booking);

            throw $e;
        }

        $payment->attachCheckoutSession($session->id, $session->url);
        $this->payments->save($payment);

        return new BookingCreated(
            $booking->getId(),
            (int) $booking->getNumber(),
            $booking->getPrice()?->cents(),
            $booking->getStatus(),
            $payment->getAmount()->cents(),
            $session->url,
            $payment->getExpiresAt(),
        );
    }
}
