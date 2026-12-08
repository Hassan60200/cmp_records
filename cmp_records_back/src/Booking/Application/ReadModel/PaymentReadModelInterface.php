<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Enum\PaymentStatus;

interface PaymentReadModelInterface
{
    /**
     * Paiements, les plus récents d'abord ; $status null : tous.
     *
     * @return list<PaymentView>
     */
    public function findAll(?PaymentStatus $status): array;
}
