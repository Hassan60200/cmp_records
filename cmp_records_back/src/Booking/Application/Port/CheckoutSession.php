<?php

namespace App\Booking\Application\Port;

/**
 * Session de paiement ouverte chez le prestataire : son identifiant et l'URL où rediriger le client.
 */
final class CheckoutSession
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
    ) {}
}
