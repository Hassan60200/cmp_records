<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Entity\Booking;

final class RecordingBookingNotifier implements BookingNotifierInterface
{
    /** @var list<string> */
    public array $calls = [];

    public function bookingConfirmed(Booking $booking): void { $this->calls[] = 'confirmed'; }
    public function bookingCancelled(Booking $booking): void { $this->calls[] = 'cancelled'; }
    public function bookingCancellationConfirmed(Booking $booking): void { $this->calls[] = 'cancellationConfirmed'; }
    public function bookingCancelledAfterAccountDeletion(Booking $booking): void { $this->calls[] = 'cancelledAfterAccountDeletion'; }
    public function bookingPaymentExpired(Booking $booking): void { $this->calls[] = 'paymentExpired'; }
    public function latePaymentRefunded(Booking $booking): void { $this->calls[] = 'latePaymentRefunded'; }
    public function bookingReminder(Booking $booking): void { $this->calls[] = 'reminder'; }
}
