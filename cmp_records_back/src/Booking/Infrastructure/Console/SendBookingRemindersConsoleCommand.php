<?php

namespace App\Booking\Infrastructure\Console;

use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersCommand;
use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Envoi manuel des rappels de la veille (le passage quotidien est fait par le Scheduler, voir BookingReminderSchedule).
 * Sans risque de doublon : une réservation déjà rappelée n'est plus sélectionnée.
 */
#[AsCommand(
    name: 'app:booking:send-reminders',
    description: 'Envoie le rappel de la veille aux clients dont la séance a lieu demain',
)]
final class SendBookingRemindersConsoleCommand extends Command
{
    public function __construct(
        private readonly SendBookingRemindersHandler $sendReminders,
        private readonly StudioClock $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Liste les réservations concernées sans envoyer d\'e-mail');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        $report = ($this->sendReminders)(new SendBookingRemindersCommand($this->clock->now(), $dryRun));

        $window = sprintf('séances du %s (%s)', $report->from->format('d/m/Y'), $report->from->getTimezone()->getName());

        if ($report->dryRun) {
            $io->note(sprintf(
                'Simulation : %d rappel(s) à envoyer pour les %s%s',
                $report->due,
                $window,
                [] === $report->dueNumbers ? '.' : ' : réservation(s) #'.implode(', #', $report->dueNumbers).'.',
            ));

            return Command::SUCCESS;
        }

        if ($report->failed > 0) {
            $io->warning(sprintf(
                '%d rappel(s) envoyé(s), %d en échec (voir les logs, ils seront retentés au prochain passage) pour les %s.',
                $report->sent,
                $report->failed,
                $window,
            ));

            return Command::FAILURE;
        }

        $io->success(sprintf('%d rappel(s) envoyé(s) pour les %s.', $report->sent, $window));

        return Command::SUCCESS;
    }
}
