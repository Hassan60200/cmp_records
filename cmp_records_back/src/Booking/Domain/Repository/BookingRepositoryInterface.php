<?php

namespace App\Booking\Domain\Repository;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use Symfony\Component\Uid\Uuid;

/**
 * Pas de suppression : une réservation annulée reste enregistrée (statut CANCELLED).
 */
interface BookingRepositoryInterface
{
    public function save(Booking $booking): void;

    public function findById(Uuid $id): ?Booking;

    /**
     * @return list<Booking>
     */
    public function findByUser(UserId $userId): array;

    /**
     * Vrai si le créneau chevauche une réservation existante non annulée (confirmée ou en attente d'acompte)
     * (deux créneaux se chevauchent si a.start < b.end ET b.start < a.end ; des créneaux bout à bout ne se chevauchent pas).
     */
    public function isSlotTaken(TimeSlot $slot): bool;

    /**
     * Réservations confirmées (ni annulées, ni en attente d'acompte) dont la séance commence dans [$from, $to[ et dont le rappel n'a pas encore
     * été envoyé, triées par heure de début.
     *
     * @return list<Booking>
     */
    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array;
}
