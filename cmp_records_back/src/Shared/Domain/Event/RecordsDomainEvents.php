<?php

namespace App\Shared\Domain\Event;

/**
 * Pour un agrégat : enregistre ses événements pendant une opération, que le cas d'usage récupère
 * (releaseEvents) après l'enregistrement de l'agrégat pour les publier.
 *
 * La liste n'est pas persistée (propriété non mappée).
 */
trait RecordsDomainEvents
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    /**
     * Renvoie les événements enregistrés depuis le dernier appel et vide la liste.
     *
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    protected function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
