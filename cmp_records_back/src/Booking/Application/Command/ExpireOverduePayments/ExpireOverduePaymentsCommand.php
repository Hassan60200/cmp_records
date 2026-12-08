<?php

namespace App\Booking\Application\Command\ExpireOverduePayments;

final class ExpireOverduePaymentsCommand
{
    public function __construct(
        /** Heure courante du studio. */
        public readonly \DateTimeImmutable $now,
        public readonly bool $dryRun = false,
    ) {}
}
