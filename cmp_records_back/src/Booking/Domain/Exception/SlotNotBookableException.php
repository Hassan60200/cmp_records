<?php

namespace App\Booking\Domain\Exception;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Entity\StudioClosure;

/**
 * Créneau refusé par BookableSlotPolicy : hors de la grille de 30 min, hors des horaires d'ouverture,
 * sur un jour fermé, à cheval sur minuit ou sur une fermeture exceptionnelle. Messages destinés au client.
 */
final class SlotNotBookableException extends \DomainException
{
    public static function offGrid(int $gridMinutes): self
    {
        return new self(sprintf(
            'Les réservations se font par tranches de %d minutes : le début et la fin doivent tomber à l\'heure pile ou à la demie (ex. 14:00 ou 14:30).',
            $gridMinutes,
        ));
    }

    public static function crossesMidnight(): self
    {
        return new self('Une séance doit se terminer le jour où elle commence (au plus tard à minuit).');
    }

    public static function dayClosed(OpeningDay $day): self
    {
        return new self(sprintf('Le studio est fermé le %s.', $day->getDay()->label()));
    }

    public static function outsideOpeningHours(OpeningDay $day): self
    {
        return new self(sprintf(
            'Le créneau demandé est en dehors des horaires d\'ouverture du studio le %s (%s - %s).',
            $day->getDay()->label(),
            $day->getOpensAt()->toString(),
            $day->getClosesAt()->toString(),
        ));
    }

    public static function duringClosure(StudioClosure $closure): self
    {
        $start = $closure->getStartAt();
        $end = $closure->getEndAt();

        $period = $closure->isAllDay()
            ? (1 === (int) $start->diff($end)->days
                ? sprintf('le %s', $start->format('d/m/Y'))
                : sprintf('du %s au %s inclus', $start->format('d/m/Y'), $end->modify('-1 day')->format('d/m/Y')))
            : sprintf('du %s au %s', $start->format('d/m/Y H:i'), $end->format('d/m/Y H:i'));

        return new self(sprintf(
            'Le studio est fermé %s (%s) : choisissez un autre créneau.',
            $period,
            $closure->getReason()->label(),
        ));
    }
}
