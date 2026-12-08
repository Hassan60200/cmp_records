<?php

namespace App\Booking\Infrastructure\Payment\Stripe;

/**
 * Webhook refusé : signature absente ou invalide, horodatage trop ancien, corps illisible.
 */
final class InvalidStripeWebhookException extends \RuntimeException
{
}
