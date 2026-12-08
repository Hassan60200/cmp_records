<?php

namespace App\Booking\Infrastructure\Scheduler;

use App\Booking\Infrastructure\Clock\StudioClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Tâches planifiées des réservations, consommées par le worker : php bin/console messenger:consume scheduler_booking_reminders.
 *
 * - Rappels de la veille : un passage par jour, à l'heure définie par BOOKING_REMINDER_CRON
 *   (expression cron, par défaut "0 18 * * *"), dans le fuseau du studio.
 * - Acomptes impayés : toutes les 5 minutes, annulation des réservations en attente d'acompte dont le délai de
 *   paiement est dépassé (filet de sécurité si le webhook checkout.session.expired de Stripe n'arrive pas).
 *
 * Stateful : si le worker était arrêté à l'heure prévue, le passage manqué (le dernier seulement)
 * est rattrapé à son redémarrage. Sans risque de doublon : les réservations déjà rappelées ou déjà expirées sont ignorées.
 */
#[AsSchedule('booking_reminders')]
final class BookingReminderSchedule implements ScheduleProviderInterface
{
    public const OVERDUE_PAYMENTS_FREQUENCY = '5 minutes';

    public function __construct(
        #[Autowire(service: 'cache.app')]
        private readonly CacheInterface $cache,
        #[Autowire('%app.booking_reminder.cron%')]
        private readonly string $cron,
    ) {}

    public function getSchedule(): Schedule
    {
        return (new Schedule())
            ->add(RecurringMessage::cron($this->cron, new SendBookingRemindersMessage(), StudioClock::TIMEZONE))
            ->add(RecurringMessage::every(self::OVERDUE_PAYMENTS_FREQUENCY, new ExpireOverduePaymentsMessage()))
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true);
    }
}
