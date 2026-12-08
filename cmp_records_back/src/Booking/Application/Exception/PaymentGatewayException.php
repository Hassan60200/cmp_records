<?php

namespace App\Booking\Application\Exception;

/**
 * Le prestataire de paiement n'a pas pu traiter la demande (indisponible, mal configuré, refus).
 * Traduite en 503 par BookingExceptionSubscriber ; le message détaillé (technique) est journalisé, pas renvoyé.
 */
final class PaymentGatewayException extends \RuntimeException
{
}
