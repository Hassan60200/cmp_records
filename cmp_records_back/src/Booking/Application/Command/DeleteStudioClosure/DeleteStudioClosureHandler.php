<?php

namespace App\Booking\Application\Command\DeleteStudioClosure;

use App\Booking\Domain\Exception\StudioClosureNotFoundException;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Supprime une fermeture : ses créneaux redeviennent réservables.
 */
final class DeleteStudioClosureHandler
{
    public function __construct(
        private readonly StudioClosureRepositoryInterface $closures,
    ) {}

    /**
     * @throws StudioClosureNotFoundException si l'id est inconnu ou n'est pas un UUID
     */
    public function __invoke(DeleteStudioClosureCommand $command): void
    {
        if (!Uuid::isValid($command->id)) {
            throw new StudioClosureNotFoundException();
        }

        $closure = $this->closures->findById(Uuid::fromString($command->id)) ?? throw new StudioClosureNotFoundException();

        $this->closures->remove($closure);
    }
}
