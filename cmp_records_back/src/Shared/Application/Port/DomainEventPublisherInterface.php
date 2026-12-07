<?php

namespace App\Shared\Application\Port;

use App\Shared\Domain\Event\DomainEvent;

/**
 * Publication des événements du domaine, appelée par un cas d'usage **après** l'enregistrement de l'agrégat.
 * Les abonnés sont exécutés de façon synchrone (pas de bus asynchrone pour les cas d'usage dans ce projet).
 */
interface DomainEventPublisherInterface
{
    public function publish(DomainEvent ...$events): void;
}
