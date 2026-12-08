<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use Symfony\Component\Uid\Uuid;

final class InMemoryBookingRepository implements BookingRepositoryInterface
{
    /** @var list<Booking> */
    public array $saved = [];

    /**
     * @param list<Booking> $bookings
     */
    public function __construct(public array $bookings = []) {}

    public function save(Booking $booking): void
    {
        $this->saved[] = $booking;
    }

    public function findById(Uuid $id): ?Booking
    {
        foreach ($this->bookings as $booking) {
            if ($booking->getId()->equals($id)) {
                return $booking;
            }
        }

        return null;
    }

    public function findByUser(UserId $userId): array
    {
        return array_values(array_filter($this->bookings, static fn (Booking $b): bool => $b->belongsTo($userId)));
    }

    public function isSlotTaken(TimeSlot $slot): bool
    {
        return false;
    }

    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return [];
    }
}
