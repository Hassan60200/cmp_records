<?php

namespace App\Booking\Infrastructure\Scheduler;

/**
 * Message planifié par BookingReminderSchedule (toutes les 5 minutes) : annule les réservations en attente
 * d'acompte dont le délai de paiement est dépassé, si le webhook Stripe n'est jamais arrivé.
 */
final class ExpireOverduePaymentsMessage
{
}
