<?php
namespace App\Booking\Domain\Repository;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\ValueObject\TimeSlot;
use Symfony\Component\Uid\Uuid;

interface BookingRepositoryInterface
{
    public function save(Booking $booking): void;
    public function findById(Uuid $id): ?Booking;
    public function delete(Uuid $id): void;
    public function findByUser(Uuid $userId): array;
    public function isSlotTaken(TimeSlot $slot): bool;
}
