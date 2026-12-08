<?php

namespace App\Reporting\Infrastructure\Http\Controller;

use App\Booking\Infrastructure\Clock\StudioClock;
use App\Reporting\Application\Query\GetDashboardStats\GetDashboardStatsHandler;
use App\Reporting\Application\Query\GetDashboardStats\GetDashboardStatsQuery;
use App\Reporting\Application\ReadModel\DashboardStats;
use App\Reporting\Application\ReadModel\PopularSlot;
use App\Reporting\Application\ReadModel\ServiceFigures;
use App\Reporting\Application\ReadModel\UpcomingBooking;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Statistiques du tableau de bord admin : GET /admin/stats?from=YYYY-MM-DD&to=YYYY-MM-DD (bornes incluses,
 * heure de Paris). Format invalide → 400 ici ; début après la fin ou plage de plus d'un an → 400 via
 * ReportingExceptionSubscriber.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminStatsController extends AbstractController
{
    #[Route('/admin/stats', name: 'admin_stats', methods: ['GET'])]
    public function __invoke(Request $request, GetDashboardStatsHandler $getStats, StudioClock $clock): JsonResponse
    {
        $query = $request->query->all();
        $timezone = new \DateTimeZone(StudioClock::TIMEZONE);

        $dates = [];
        foreach (['from', 'to'] as $param) {
            $value = $query[$param] ?? null;
            if (null === $value || '' === $value) {
                $dates[$param] = null;

                continue;
            }
            $date = \is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone) : false;
            // Le double contrôle rejette les dates inexistantes que PHP « corrige » (2026-02-30 → 2026-03-02)
            if (false === $date || $date->format('Y-m-d') !== $value) {
                return new JsonResponse(
                    ['message' => sprintf('Le paramètre "%s" doit être une date au format AAAA-MM-JJ.', $param)],
                    Response::HTTP_BAD_REQUEST,
                );
            }
            $dates[$param] = $date;
        }

        $response = new JsonResponse();
        // Heures et taux restent des décimaux même ronds (3.0 et non 3)
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData(self::toArray($getStats(new GetDashboardStatsQuery($dates['from'], $dates['to'], $clock->now()))));
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(DashboardStats $stats): array
    {
        return [
            'period' => [
                'from' => $stats->period->from()->format('Y-m-d'),
                'to' => $stats->period->to()->format('Y-m-d'),
                'timezone' => StudioClock::TIMEZONE,
            ],
            'totals' => [
                'confirmedBookings' => $stats->confirmed,
                'cancelledBookings' => $stats->cancelled,
                'pendingBookings' => $stats->pending,
                'unpaidExpiredBookings' => $stats->unpaidExpired,
                'cancellationRate' => $stats->cancellationRate,
                'bookedHours' => self::hours($stats->confirmedMinutes),
                'newCustomers' => $stats->newCustomers,
                'unreadMessages' => $stats->unreadMessages,
                ...self::revenue($stats->revenueCents, $stats->unpriced),
                ...self::deposits($stats->depositsCollectedCents, $stats->depositsRefundedCents),
            ],
            'monthly' => array_map(static fn (array $m): array => [
                'month' => $m['month'],
                'confirmedBookings' => $m['confirmed'],
                'cancelledBookings' => $m['cancelled'],
                'newCustomers' => $m['newCustomers'],
                'bookedHours' => self::hours($m['confirmedMinutes']),
                ...self::revenue($m['revenueCents'], $m['unpriced']),
                ...self::deposits($m['depositsCollectedCents'], $m['depositsRefundedCents']),
            ], $stats->monthly),
            'services' => array_map(static fn (ServiceFigures $s): array => [
                'service' => $s->service,
                'name' => $s->name,
                'active' => $s->active,
                'confirmedBookings' => $s->confirmed,
                'bookedHours' => self::hours($s->confirmedMinutes),
                ...self::revenue($s->revenueCents, $s->unpriced),
            ], $stats->services),
            'upcomingBookings' => array_map(static fn (UpcomingBooking $b): array => [
                'id' => $b->number,
                'startAt' => $b->startAt->format('Y-m-d H:i:s'),
                'endAt' => $b->endAt->format('Y-m-d H:i:s'),
                'service' => $b->service,
                'serviceName' => $b->serviceName,
                'customerName' => trim($b->customerFirstName.' '.$b->customerLastName),
            ], $stats->upcoming),
            'popularSlots' => array_map(static fn (PopularSlot $s): array => [
                'dayOfWeek' => $s->dayOfWeek,
                'startHour' => $s->startHour,
                'endHour' => $s->startHour + 1,
                'confirmedBookings' => $s->confirmed,
            ], $stats->popularSlots),
        ];
    }

    /**
     * Chiffre d'affaires des réservations confirmées (prix figés) : "revenueCents" (entier exact, centimes TTC,
     * référence pour tout calcul) et "revenue" (euros, 2 décimales, pour l'affichage, clé historique du front) ;
     * "unpricedBookings" : confirmées sans prix figé (service sans tarif), exclues du chiffre d'affaires.
     *
     * @return array{revenue: float, revenueCents: int, unpricedBookings: int}
     */
    private static function revenue(int $cents, int $unpriced): array
    {
        return [
            'revenue' => round($cents / 100, 2),
            'revenueCents' => $cents,
            'unpricedBookings' => $unpriced,
        ];
    }

    /**
     * Acomptes en ligne des séances de la période (centimes TTC) : encaissés (y compris remboursés depuis),
     * remboursés, et net conservé par le studio (encaissés - remboursés).
     *
     * @return array{depositsCollectedCents: int, depositsRefundedCents: int, depositsNetCents: int}
     */
    private static function deposits(int $collected, int $refunded): array
    {
        return [
            'depositsCollectedCents' => $collected,
            'depositsRefundedCents' => $refunded,
            'depositsNetCents' => $collected - $refunded,
        ];
    }

    private static function hours(int $minutes): float
    {
        return round($minutes / 60, 2);
    }
}
