<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineOpeningHoursRepository implements OpeningHoursRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function get(): WeeklyOpeningHours
    {
        $stored = [];
        foreach ($this->em->getRepository(OpeningDay::class)->findAll() as $day) {
            $stored[$day->getDay()->value] = $day;
        }

        // Les 7 lignes sont insérées par la migration ; un jour absent (base créée sans migrations) prend les horaires par défaut
        return WeeklyOpeningHours::fromDays(array_map(
            static fn (DayOfWeek $day): OpeningDay => $stored[$day->value] ?? OpeningDay::byDefault($day),
            DayOfWeek::cases(),
        ));
    }

    public function save(WeeklyOpeningHours $openingHours): void
    {
        foreach ($openingHours->all() as $day) {
            $this->em->persist($day);
        }
        $this->em->flush();
    }
}
