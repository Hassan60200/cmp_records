<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Booking\Domain\Enum\ServiceType;
use App\Repository\BookingRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
        new Get(
            uriTemplate: '/bookings/user/{userId}',
            requirements: ['userId' => '\d+'],
            controller: 'App\Controller\BookingController::getBookingsByUserId',
            normalizationContext: ['groups' => ['booking:read']],
        ),
        new Get(
            uriTemplate: '/booking/services',
            controller: 'App\Controller\BookingController::getServices',
            normalizationContext: ['groups' => ['booking:read']],
        ),
        new Post(
            uriTemplate: '/bookings',
            controller: 'App\Controller\BookingController::create',
        ),
        new Delete(),
        new Patch(),
    ]
)
]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $startAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $endAt = null;

    #[ORM\Column(length: 255)]
    private ?string $totalTime = null;

    #[ORM\ManyToOne(cascade: ['persist'], inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'string', enumType: ServiceType::class)]
    private ServiceType $service;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStartAt(): ?\DateTimeImmutable
    {
        return $this->startAt;
    }

    public function setStartAt(\DateTimeImmutable $startAt): static
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTimeImmutable
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTimeImmutable $endAt): static
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getTotalTime(): ?string
    {
        return $this->totalTime;
    }

    public function setTotalTime(string $totalTime): static
    {
        if ($this->startAt && $this->endAt) {
            $interval = $this->startAt->diff($this->endAt);
            $totalTime = $interval->format('%H:%I:%S');
        } else {
            throw new \InvalidArgumentException('Both start and end times must be set to calculate total time.');
        }
        $this->totalTime = $totalTime;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getService(): ServiceType
    {
        return $this->service;
    }

    public function setService(ServiceType $service): self
    {
        $this->service = $service;

        return $this;
    }
}
