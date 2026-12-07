<?php

namespace App\Booking\Application\Command\CreateStudioClosure;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Exception\InvalidStudioClosureException;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;

final class CreateStudioClosureHandler
{
    public function __construct(
        private readonly StudioClosureRepositoryInterface $closures,
        private readonly BookingReadModelInterface $bookings,
    ) {}

    /**
     * @throws InvalidStudioClosureException si la période est incohérente ou passée
     */
    public function __invoke(CreateStudioClosureCommand $command): StudioClosureCreated
    {
        $closure = $command->allDay
            ? StudioClosure::forFullDays($command->start, $command->end, $command->reason, $command->comment, $command->now)
            : StudioClosure::forPeriod($command->start, $command->end, $command->reason, $command->comment, $command->now);

        $this->closures->save($closure);

        return new StudioClosureCreated(
            StudioClosureView::fromEntity($closure),
            $this->bookings->findConfirmedOverlapping($closure->getStartAt(), $closure->getEndAt()),
        );
    }
}
