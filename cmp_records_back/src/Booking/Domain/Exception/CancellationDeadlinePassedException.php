<?php

namespace App\Booking\Domain\Exception;

/**
 * Le client ne peut plus annuler lui-même : la séance commence dans moins de 48 h (ou a déjà commencé).
 */
final class CancellationDeadlinePassedException extends \DomainException
{
    public function __construct(int $hours)
    {
        parent::__construct(sprintf('A booking cannot be cancelled by the customer less than %d hours before it starts.', $hours));
    }
}
