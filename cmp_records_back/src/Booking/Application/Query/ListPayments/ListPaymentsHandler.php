<?php

namespace App\Booking\Application\Query\ListPayments;

use App\Booking\Application\ReadModel\PaymentReadModelInterface;
use App\Booking\Application\ReadModel\PaymentView;

/**
 * Liste des paiements d'acompte pour l'administration (GET /admin/payments).
 */
final class ListPaymentsHandler
{
    public function __construct(
        private readonly PaymentReadModelInterface $readModel,
    ) {}

    /**
     * @return list<PaymentView>
     */
    public function __invoke(ListPaymentsQuery $query): array
    {
        return $this->readModel->findAll($query->status);
    }
}
