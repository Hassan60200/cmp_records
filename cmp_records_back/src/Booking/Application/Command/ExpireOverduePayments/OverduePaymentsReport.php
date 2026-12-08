<?php

namespace App\Booking\Application\Command\ExpireOverduePayments;

final class OverduePaymentsReport
{
    /**
     * @param list<int> $bookingNumbers réservations concernées (toutes, y compris ignorées ou en échec)
     */
    public function __construct(
        /** Paiements en attente dont l'échéance (+ marge) est dépassée. */
        public readonly int $due,
        /** Réservations annulées, créneau libéré. */
        public readonly int $expired,
        /** Sessions déjà payées chez le prestataire : laissées au webhook de confirmation. */
        public readonly int $paidMeanwhile,
        /** Prestataire injoignable : retentées au passage suivant. */
        public readonly int $failed,
        public readonly bool $dryRun,
        public readonly array $bookingNumbers,
    ) {}
}
