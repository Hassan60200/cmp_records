<?php

namespace App\Booking\Application\Command\SendBookingReminders;

/**
 * Envoi des rappels de la veille.
 *
 * $now porte le fuseau du studio (Europe/Paris) : « demain » est le jour calendaire qui suit $now dans ce fuseau,
 * de 00:00 inclus à 00:00 le surlendemain exclu. Les heures de séance sont stockées en heure locale du studio.
 * $dryRun : liste les réservations concernées sans envoyer d'e-mail ni rien enregistrer.
 */
final class SendBookingRemindersCommand
{
    public function __construct(
        public readonly \DateTimeImmutable $now,
        public readonly bool $dryRun = false,
    ) {}
}
