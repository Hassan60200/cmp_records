<?php
// src/Service/Booking/BookingCreator.php
namespace App\Service;

use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Dto\CreateBookingDto;
use App\Entity\Booking;
use App\Entity\User;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class BookingService
{
    private const API_DATE_FORMAT = 'Y-m-d\TH:i:s';
    // Le front envoie l'heure locale du studio, sans fuseau
    private const STUDIO_TIMEZONE = 'Europe/Paris';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ServiceCatalog         $serviceCatalog,
        private readonly ValidatorInterface     $validator,
        private readonly BookingRepository      $bookingRepository,
        private readonly EmailNotificationManager $emailNotificationManager
    )
    {
    }

    /**
     * @throws \InvalidArgumentException si les données sont invalides
     * @throws SlotAlreadyTakenException si le créneau chevauche une réservation existante
     */
    public function create(CreateBookingDto $dto, User $user): Booking
    {
        $violations = $this->validator->validate($dto);
        if (\count($violations) > 0) {
            throw new \InvalidArgumentException((string)$violations);
        }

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

        // Format strict attendu du front : "YYYY-MM-DDTHH:mm:00" (pas de "+10 years" ni "now")
        $timezone = new \DateTimeZone(self::STUDIO_TIMEZONE);
        $start = \DateTimeImmutable::createFromFormat('!'.self::API_DATE_FORMAT, $dto->startAt, $timezone);
        $end = \DateTimeImmutable::createFromFormat('!'.self::API_DATE_FORMAT, $dto->endAt, $timezone);
        if (!$start || !$end) {
            throw new \InvalidArgumentException('Invalid "startAt" or "endAt" datetime (expected YYYY-MM-DDTHH:mm:ss).');
        }
        if ($end <= $start) {
            throw new \InvalidArgumentException('"endAt" must be after "startAt".');
        }
        if ($start < new \DateTimeImmutable('now', $timezone)) {
            throw new \InvalidArgumentException('Cannot book a slot in the past.');
        }
        // TODO(DDD) : contrôles en doublon de Booking::create (isPast) et CreateBookingHandler (isSlotTaken),
        // à supprimer quand le handler sera branché. Limite connue : deux requêtes simultanées sur le même
        // créneau peuvent toutes deux passer ce contrôle (pas de verrou) ; à traiter avec un verrou en base.
        if ($this->bookingRepository->hasOverlap($start, $end)) {
            throw new SlotAlreadyTakenException();
        }

        $booking = (new Booking())
            ->setStartAt($start)
            ->setEndAt($end)
            ->setUser($user)
            ->setService($serviceEnum)
            ->setTotalTime($dto->totalTime ?? '0')
            ->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($booking);
        $this->em->flush();


        try {
            $this->emailNotificationManager->successBooking($booking);
        } catch (\Exception $e) {
            // Log the error but don't fail the booking creation
            error_log('Failed to send booking confirmation email: ' . $e->getMessage());
        }

        return $booking;
    }

    public function getAdminBookings()
    {
        $bookings = $this->bookingRepository->getAdminBookings();
        return new JsonResponse(
            array_map(function ($booking) {
                return [
                    'id' => $booking->getId(),
                    'startAt' => $booking->getStartAt()->format('Y-m-d H:i:s'),
                    'endAt' => $booking->getEndAt()->format('Y-m-d H:i:s'),
                    'totalTime' => $booking->getTotalTime(),
                    'createdAt' => $booking->getCreatedAt()->format('Y-m-d H:i:s'),
                    'user' => [
                        'id' => $booking->getUser()->getId(),
                        'firstName' => $booking->getUser()->getFirstName(),
                        'lastName' => $booking->getUser()->getLastName(),
                        'email' => $booking->getUser()->getEmail(),
                    ],
                    'service' => [
                        'id' => $booking->getService()->value,
                        'name' => $booking->getService()->name,
                    ],
                ];
            }, $bookings)
        );
    }
}
