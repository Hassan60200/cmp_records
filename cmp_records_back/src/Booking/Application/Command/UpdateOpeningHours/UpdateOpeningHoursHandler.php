<?php

namespace App\Booking\Application\Command\UpdateOpeningHours;

use App\Booking\Application\ReadModel\OpeningDayView;
use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Exception\InvalidOpeningHoursException;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeOfDay;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;

/**
 * Les réservations existantes ne sont pas touchées : un changement d'horaires ne s'applique qu'aux
 * nouvelles réservations.
 */
final class UpdateOpeningHoursHandler
{
    public function __construct(
        private readonly OpeningHoursRepositoryInterface $openingHours,
    ) {}

    /**
     * @return list<OpeningDayView> du lundi au dimanche
     *
     * @throws InvalidOpeningHoursException si un jour est invalide, manquant ou en double
     */
    public function __invoke(UpdateOpeningHoursCommand $command): array
    {
        $current = $this->openingHours->get();

        $requested = [];
        foreach ($command->days as $data) {
            $day = DayOfWeek::tryFrom($data['dayOfWeek'])
                ?? throw new InvalidOpeningHoursException(sprintf('Jour de la semaine invalide : %d (1 = lundi … 7 = dimanche).', $data['dayOfWeek']));
            // Validation de la semaine complète avant toute modification des entités chargées
            $requested[] = OpeningDay::create($day, $data['open'], TimeOfDay::fromString($data['opensAt']), TimeOfDay::fromString($data['closesAt']));
        }
        $week = WeeklyOpeningHours::fromDays($requested);

        foreach ($week->all() as $new) {
            $current->forDay($new->getDay())->reschedule($new->isOpen(), $new->getOpensAt(), $new->getClosesAt());
        }
        $this->openingHours->save($current);

        return array_map(OpeningDayView::fromEntity(...), $current->all());
    }
}
