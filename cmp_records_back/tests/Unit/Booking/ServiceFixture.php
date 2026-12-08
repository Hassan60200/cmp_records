<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\ServiceSlug;

/**
 * Services pour les tests unitaires (sans base).
 */
final class ServiceFixture
{
    private function __construct() {}

    /**
     * $hourlyPriceCents null : service sans tarif.
     */
    public static function service(
        string $slug = 'recording',
        string $name = 'Enregistrement',
        ?int $hourlyPriceCents = null,
        int $minDurationMinutes = 30,
    ): Service {
        return Service::create(
            ServiceSlug::fromString($slug),
            $name,
            $name.' au studio',
            null === $hourlyPriceCents ? null : Money::fromCents($hourlyPriceCents),
            MinimumDuration::ofMinutes($minDurationMinutes),
            1,
        );
    }
}
