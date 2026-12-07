<?php

namespace App\Shared\Infrastructure\Event;

use App\Shared\Application\Port\DomainEventPublisherInterface;
use App\Shared\Domain\Event\DomainEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Publie les événements du domaine sur l'EventDispatcher de Symfony (synchrone) : un abonné s'enregistre
 * avec #[AsEventListener(event: XxxEvent::class)] ou un EventSubscriberInterface sur la classe de l'événement.
 */
final class SymfonyDomainEventPublisher implements DomainEventPublisherInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
