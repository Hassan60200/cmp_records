<?php
// src/Service/Booking/BookingCreator.php
namespace App\Service;

use ApiPlatform\Metadata\IriConverterInterface;
use App\Dto\CreateBookingDto;
use App\Entity\Booking;
use App\Entity\User;
use App\Enum\ServiceType;
use App\Service\ServiceCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class BookingService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IriConverterInterface $iriConverter,
        private readonly ServiceCatalog $serviceCatalog,
        private readonly ValidatorInterface $validator,
    ) {}

    /**
     * @throws \InvalidArgumentException si les données sont invalides
     */
    public function create(CreateBookingDto $dto): Booking
    {
        // 1) Validation simple du DTO
        $violations = $this->validator->validate($dto);
        if (\count($violations) > 0) {
            throw new \InvalidArgumentException((string) $violations);
        }

        // 2) Conversion service -> enum (accepte id 1/2/3 ou 'recording'|'mixing'|'production')
        $serviceEnum = $this->serviceCatalog->fromValueOrId($dto->service);
        if (!$serviceEnum instanceof ServiceType) {
            $allowed = array_map(
                fn(array $a) => "{$a['id']} ({$a['value']})",
                $this->serviceCatalog->allowed()
            );
            throw new \InvalidArgumentException(
                'Invalid "service". Allowed: ' . implode(', ', $allowed)
            );
        }

        // 3) Conversion dates
        try {
            $start = new \DateTimeImmutable($dto->startAt);
            $end   = new \DateTimeImmutable($dto->endAt);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Invalid "startAt" or "endAt" datetime.');
        }
        if ($end <= $start) {
            throw new \InvalidArgumentException('"endAt" must be after "startAt".');
        }

        // 4) Récupération de l’utilisateur via IRI API Platform
        /** @var User $user */
        $user = $this->iriConverter->getResourceFromIri($dto->userIri);

        // 5) Construction + persistence
        $booking = (new Booking())
            ->setStartAt($start)
            ->setEndAt($end)
            ->setUser($user)
            ->setService($serviceEnum)
            ->setTotalTime($dto->totalTime ?? '0')
            ->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($booking);
        $this->em->flush();

        return $booking;
    }
}
