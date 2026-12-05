<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Créneau demandé : jour de la semaine et tranche d'une heure contenant l'heure de début de la séance
 * (ex. une séance de 10:30 compte dans la tranche 10:00-11:00), heure locale du studio.
 */
final class PopularSlot
{
    public function __construct(
        /** 1 = lundi … 7 = dimanche (ISO-8601). */
        public readonly int $dayOfWeek,
        /** Heure de début de la tranche, 0 à 23. */
        public readonly int $startHour,
        public readonly int $confirmed,
    ) {}
}
