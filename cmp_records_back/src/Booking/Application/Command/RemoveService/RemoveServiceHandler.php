<?php

namespace App\Booking\Application\Command\RemoveService;

use App\Booking\Application\ReadModel\ServiceReadModelInterface;
use App\Booking\Application\ReadModel\ServiceView;
use App\Booking\Domain\Exception\ServiceNotFoundException;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Retrait d'un service : suppression physique s'il n'a jamais été réservé ; sinon **désactivation** (les
 * réservations, l'historique et les statistiques continuent de le référencer).
 */
final class RemoveServiceHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $services,
        private readonly ServiceReadModelInterface $views,
    ) {}

    /**
     * @throws ServiceNotFoundException si l'id est inconnu ou n'est pas un UUID
     */
    public function __invoke(RemoveServiceCommand $command): ServiceRemoval
    {
        if (!Uuid::isValid($command->id)) {
            throw new ServiceNotFoundException();
        }
        $id = Uuid::fromString($command->id);
        $service = $this->services->findById($id) ?? throw new ServiceNotFoundException();

        if (!$this->services->hasBookings($id)) {
            $this->services->remove($service);

            return ServiceRemoval::deleted();
        }

        if ($service->isActive()) {
            $service->deactivate();
            $this->services->save($service);
        }

        return ServiceRemoval::deactivated($this->views->findById($id) ?? ServiceView::fromEntity($service));
    }
}
