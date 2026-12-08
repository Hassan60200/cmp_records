<?php

namespace App\Shared\Domain\Event;

/**
 * Fait métier survenu dans un agrégat (au passé : UserPasswordChanged, UserAccountDeleted…).
 *
 * Un événement est immuable et ne transporte que des identifiants et des dates, jamais de données
 * personnelles (e-mail, nom…) : il peut être journalisé ou relayé sans fuite.
 */
interface DomainEvent
{
    public function occurredAt(): \DateTimeImmutable;
}
