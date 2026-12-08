<?php

namespace App\Booking\Infrastructure\Scheduler;

use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsCommand;
use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ExpireOverduePaymentsMessageHandler
{
    public function __construct(
        private readonly ExpireOverduePaymentsHandler $expireOverduePayments,
        private readonly StudioClock $clock,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ExpireOverduePaymentsMessage $message): void
    {
        $report = ($this->expireOverduePayments)(new ExpireOverduePaymentsCommand($this->clock->now()));
        if (0 === $report->due) {
            return;
        }

        $this->logger->info('Overdue deposit payments: {expired} expired, {paid} paid meanwhile, {failed} failed.', [
            'expired' => $report->expired,
            'paid' => $report->paidMeanwhile,
            'failed' => $report->failed,
        ]);
    }
}
