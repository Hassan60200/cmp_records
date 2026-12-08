<?php

namespace App\Contact\Domain\Exception;

final class ContactMessageNotFoundException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Message introuvable.');
    }
}
