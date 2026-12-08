<?php

namespace App\Booking\Infrastructure\Console;

use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsCommand;
use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Passage manuel du filet de sécurité des acomptes (le passage régulier est fait par le Scheduler, toutes les 5 min).
 */
#[AsCommand(
    name: 'app:booking:expire-pending-payments',
    description: 'Annule les réservations en attente d\'acompte dont le délai de paiement est dépassé',
)]
final class ExpireOverduePaymentsConsoleCommand extends Command
{
    public function __construct(
        private readonly ExpireOverduePaymentsHandler $expireOverduePayments,
        private readonly StudioClock $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Liste les réservations concernées sans rien annuler');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $report = ($this->expireOverduePayments)(new ExpireOverduePaymentsCommand($this->clock->now(), (bool) $input->getOption('dry-run')));
        $numbers = [] === $report->bookingNumbers ? '' : ' : réservation(s) #'.implode(', #', $report->bookingNumbers);

        if ($report->dryRun) {
            $io->note(sprintf('Simulation : %d réservation(s) en attente d\'acompte à annuler%s.', $report->due, $numbers));

            return Command::SUCCESS;
        }

        $message = sprintf(
            '%d réservation(s) annulée(s) faute de paiement, %d payée(s) entre-temps (confirmées par le webhook), %d en échec%s.',
            $report->expired,
            $report->paidMeanwhile,
            $report->failed,
            $numbers,
        );
        if ($report->failed > 0) {
            $io->warning($message.' Les échecs seront retentés au prochain passage.');

            return Command::FAILURE;
        }
        $io->success($message);

        return Command::SUCCESS;
    }
}
