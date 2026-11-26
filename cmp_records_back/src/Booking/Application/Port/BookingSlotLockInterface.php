<?php

namespace App\Booking\Application\Port;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;

/**
 * Exclusion mutuelle des créations de réservation : la vérification de chevauchement et l'enregistrement
 * doivent s'exécuter sans qu'une autre réservation puisse être insérée entre les deux.
 * L'implémentation (verrou en base + transaction) est fournie par l'Infrastructure.
 */
interface BookingSlotLockInterface
{
    /**
     * Exécute $operation sous verrou exclusif et dans une transaction (validée si $operation réussit,
     * annulée si elle lève une exception, qui est relancée).
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     *
     * @throws BookingSlotLockUnavailableException si le verrou n'a pas pu être obtenu à temps
     */
    public function synchronized(callable $operation): mixed;
}
