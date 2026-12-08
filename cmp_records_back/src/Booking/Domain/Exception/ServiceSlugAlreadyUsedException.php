<?php

namespace App\Booking\Domain\Exception;

final class ServiceSlugAlreadyUsedException extends \DomainException
{
    public function __construct(string $slug)
    {
        parent::__construct(sprintf('Le slug "%s" est déjà utilisé par un autre service.', $slug));
    }
}
