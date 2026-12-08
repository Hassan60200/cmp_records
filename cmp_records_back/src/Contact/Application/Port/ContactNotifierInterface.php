<?php

namespace App\Contact\Application\Port;

use App\Contact\Domain\Entity\ContactMessage;

interface ContactNotifierInterface
{
    /**
     * Prévient le studio qu'un message de contact est arrivé. Ne lève pas d'exception :
     * un e-mail qui ne part pas ne doit pas faire échouer l'envoi du formulaire (le message est enregistré).
     */
    public function contactMessageReceived(ContactMessage $message): void;
}
