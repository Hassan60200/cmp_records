<?php

namespace App\Booking\Infrastructure\Http;

use App\Booking\Application\ReadModel\Planning\PlanningBookingView;
use App\Booking\Application\ReadModel\Planning\PlanningFigures;

/**
 * JSON du planning admin (GET /admin/planning, POST /admin/bookings, PATCH /admin/bookings/{id}/note).
 * Contient la note interne et les coordonnées du client : routes admin uniquement.
 * Dates "YYYY-MM-DDTHH:MM:SS", heure murale de Paris (comme les créneaux et les fermetures).
 */
final class PlanningJson
{
    private function __construct() {}

    /**
     * @return array<string, mixed>
     */
    public static function booking(PlanningBookingView $b): array
    {
        return [
            'id' => $b->number,
            'startAt' => $b->startAt->format(AvailabilityJson::DATETIME_FORMAT),
            'endAt' => $b->endAt->format(AvailabilityJson::DATETIME_FORMAT),
            'durationMinutes' => $b->durationMinutes,
            'status' => $b->status->value,
            'origin' => $b->origin->value,
            'service' => [
                'slug' => $b->serviceSlug,
                'name' => $b->serviceName,
                'color' => $b->serviceColor,
            ],
            'priceCents' => $b->priceCents,
            'deposit' => null === $b->deposit ? null : [
                'status' => $b->deposit->status,
                'amountCents' => $b->deposit->amountCents,
            ],
            'customer' => [
                'id' => $b->customer->id,
                'firstName' => $b->customer->firstName,
                'lastName' => $b->customer->lastName,
                'email' => $b->customer->email,
                'phone' => $b->customer->phone,
                'deleted' => $b->customer->deleted,
            ],
            'internalNote' => $b->internalNote,
            'createdAt' => $b->createdAt->format(AvailabilityJson::DATETIME_FORMAT),
        ];
    }

    /**
     * @return array<string, int>
     */
    public static function figures(PlanningFigures $f): array
    {
        return [
            'confirmedBookings' => $f->confirmedBookings,
            'pendingBookings' => $f->pendingBookings,
            'cancelledBookings' => $f->cancelledBookings,
            'bookedMinutes' => $f->bookedMinutes,
            'depositsCollectedCents' => $f->depositsCollectedCents,
            'depositsRefundedCents' => $f->depositsRefundedCents,
            'depositsNetCents' => $f->depositsNetCents(),
            'depositsAwaitingPaymentCents' => $f->depositsAwaitingPaymentCents,
            'depositsDueAtStudioCents' => $f->depositsDueAtStudioCents,
            'depositsOutstandingCents' => $f->depositsOutstandingCents(),
        ];
    }
}
