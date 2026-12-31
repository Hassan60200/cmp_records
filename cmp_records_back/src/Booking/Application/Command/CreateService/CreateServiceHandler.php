<?php

namespace App\Booking\Application\Command\CreateService;

use App\Booking\Application\ReadModel\ServiceView;
use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\Exception\InvalidMoneyException;
use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\Exception\ServiceSlugAlreadyUsedException;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\ServiceSlug;

final class CreateServiceHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $services,
    ) {}

    /**
     * @throws InvalidServiceException|InvalidMoneyException si une valeur est invalide
     * @throws ServiceSlugAlreadyUsedException si le slug est déjà pris
     */
    public function __invoke(CreateServiceCommand $command): ServiceView
    {
        $slug = ServiceSlug::fromString($command->slug);
        if (null !== $this->services->findBySlug($slug->toString())) {
            throw new ServiceSlugAlreadyUsedException($slug->toString());
        }

        $service = Service::create(
            $slug,
            $command->name,
            $command->description,
            null === $command->hourlyPriceCents ? null : Money::fromCents($command->hourlyPriceCents),
            MinimumDuration::ofMinutes($command->minDurationMinutes),
            $command->displayOrder ?? $this->services->maxDisplayOrder() + 1,
            $command->active,
            null === $command->color ? null : HexColor::fromString($command->color),
        );
        $this->services->save($service);

        return ServiceView::fromEntity($service);
    }
}
