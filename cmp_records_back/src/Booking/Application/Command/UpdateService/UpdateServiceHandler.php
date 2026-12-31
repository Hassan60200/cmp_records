<?php

namespace App\Booking\Application\Command\UpdateService;

use App\Booking\Application\ReadModel\ServiceReadModelInterface;
use App\Booking\Application\ReadModel\ServiceView;
use App\Booking\Domain\Exception\InvalidMoneyException;
use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\Exception\ServiceNotFoundException;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use Symfony\Component\Uid\Uuid;

/**
 * Nom, description, prix horaire (null = sans tarif), durée minimale, activation, ordre d'affichage, couleur.
 * Les réservations existantes gardent leur prix figé.
 */
final class UpdateServiceHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $services,
        private readonly ServiceReadModelInterface $views,
    ) {}

    /**
     * @throws ServiceNotFoundException si l'id est inconnu ou n'est pas un UUID
     * @throws InvalidServiceException|InvalidMoneyException si une valeur est invalide ou si le slug change
     */
    public function __invoke(UpdateServiceCommand $command): ServiceView
    {
        if (!Uuid::isValid($command->id)) {
            throw new ServiceNotFoundException();
        }
        $id = Uuid::fromString($command->id);
        $service = $this->services->findById($id) ?? throw new ServiceNotFoundException();

        if (null !== $command->slug && $command->slug !== $service->getSlug()->toString()) {
            throw new InvalidServiceException('Le slug d\'un service ne peut pas être modifié.');
        }

        if (null !== $command->name) {
            $service->rename($command->name);
        }
        if (null !== $command->description) {
            $service->describe($command->description);
        }
        if ($command->hourlyPriceProvided) {
            $service->changeHourlyPrice(null === $command->hourlyPriceCents ? null : Money::fromCents($command->hourlyPriceCents));
        }
        if (null !== $command->minDurationMinutes) {
            $service->changeMinimumDuration(MinimumDuration::ofMinutes($command->minDurationMinutes));
        }
        if (null !== $command->displayOrder) {
            $service->moveTo($command->displayOrder);
        }
        if (null !== $command->color) {
            $service->recolor(HexColor::fromString($command->color));
        }
        if (true === $command->active) {
            $service->activate();
        } elseif (false === $command->active) {
            $service->deactivate();
        }

        $this->services->save($service);

        return $this->views->findById($id) ?? ServiceView::fromEntity($service);
    }
}
