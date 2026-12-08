<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Application\Service\DepositSettlement;
use App\Booking\Domain\Policy\DepositRefundPolicy;
use App\Tests\Support\Payment\FakePaymentGateway;
use Psr\Log\NullLogger;

final class DepositFixture
{
    /** Règlement d'acompte sur un dépôt sans paiement : sans effet (réservations sans acompte). */
    public static function noDeposit(): DepositSettlement
    {
        return self::settlement(new InMemoryPaymentRepository());
    }

    public static function settlement(InMemoryPaymentRepository $payments): DepositSettlement
    {
        return new DepositSettlement($payments, new FakePaymentGateway(), new DepositRefundPolicy(), new NullLogger());
    }
}
