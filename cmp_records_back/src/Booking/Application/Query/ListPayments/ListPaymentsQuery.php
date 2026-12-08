<?php

namespace App\Booking\Application\Query\ListPayments;

use App\Booking\Domain\Enum\PaymentStatus;

final class ListPaymentsQuery
{
    public function __construct(
        /** Filtre facultatif par statut. */
        public readonly ?PaymentStatus $status = null,
    ) {}
}
