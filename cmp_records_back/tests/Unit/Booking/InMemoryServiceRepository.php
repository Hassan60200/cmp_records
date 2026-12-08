<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Dépôt de services en mémoire pour les tests unitaires. $withBookings : ids (RFC 4122) des services
 * auxquels une réservation est rattachée.
 */
final class InMemoryServiceRepository implements ServiceRepositoryInterface
{
    /** @var array<string, Service> */
    private array $services = [];

    /**
     * @param list<Service> $services
     * @param list<string> $withBookings
     */
    public function __construct(array $services = [], private array $withBookings = [])
    {
        foreach ($services as $service) {
            $this->save($service);
        }
    }

    public function save(Service $service): void
    {
        $this->services[$service->getId()->toRfc4122()] = $service;
    }

    public function remove(Service $service): void
    {
        unset($this->services[$service->getId()->toRfc4122()]);
    }

    public function findById(Uuid $id): ?Service
    {
        return $this->services[$id->toRfc4122()] ?? null;
    }

    public function findBySlug(string $slug): ?Service
    {
        foreach ($this->services as $service) {
            if ($service->getSlug()->toString() === $slug) {
                return $service;
            }
        }

        return null;
    }

    public function hasBookings(Uuid $serviceId): bool
    {
        return \in_array($serviceId->toRfc4122(), $this->withBookings, true);
    }

    public function maxDisplayOrder(): int
    {
        return array_reduce($this->services, static fn (int $max, Service $s): int => max($max, $s->getDisplayOrder()), 0);
    }

    public function has(Uuid $id): bool
    {
        return isset($this->services[$id->toRfc4122()]);
    }
}
