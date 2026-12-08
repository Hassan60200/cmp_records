<?php

namespace App\Tests\Functionnal;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Uid\Uuid;

/**
 * GET /admin/stats : valeurs exactes sur un jeu de données connu, heure figée au vendredi 15 mai 2026 12:00 (Paris).
 *
 * Les réservations sont insérées en SQL (séances passées, statuts quelconques : impossible via l'agrégat).
 * Les dates d'inscription sont écrites, comme le fait l'application, dans le fuseau PHP par défaut ; le test
 * principal tourne avec Europe/Paris et UTC comme fuseau par défaut pour vérifier le rattachement aux mois de Paris.
 */
final class AdminStatsApiTest extends ApiTestCase
{
    use ClockSensitiveTrait;

    private const NOW = '2026-05-15 12:00:00';

    private string $defaultTimezone;

    protected function setUp(): void
    {
        $this->defaultTimezone = date_default_timezone_get();
        parent::setUp();
        self::mockTime(new \DateTimeImmutable(self::NOW, new \DateTimeZone('Europe/Paris')));
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->defaultTimezone);
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function storageTimezones(): iterable
    {
        yield 'fuseau PHP Europe/Paris' => ['Europe/Paris'];
        yield 'fuseau PHP UTC' => ['UTC'];
    }

    #[DataProvider('storageTimezones')]
    public function testDefaultPeriodIsTheLastSixMonthsWithExactFigures(string $storageTimezone): void
    {
        date_default_timezone_set($storageTimezone);
        $admin = $this->seed();

        $this->api('GET', '/admin/stats', $admin);

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            'period' => ['from' => '2025-12-01', 'to' => '2026-05-31', 'timezone' => 'Europe/Paris'],
            'totals' => [
                'confirmedBookings' => 8,
                'cancelledBookings' => 3,
                'pendingBookings' => 1,
                'unpaidExpiredBookings' => 0,
                'cancellationRate' => 27.3,
                'bookedHours' => 15.0,
                'newCustomers' => 3,
                'unreadMessages' => 2,
                // Confirmées de la période : 80,00 + 90,00 + 150,00 + 100,01 + 80,00 + 80,50 ; 2 sans tarif (n° 4 et 10)
                'revenue' => 580.51,
                'revenueCents' => 58051,
                'unpricedBookings' => 2,
                'depositsCollectedCents' => 0,
                'depositsRefundedCents' => 0,
                'depositsNetCents' => 0,
            ],
            'monthly' => [
                self::month('2025-12', 1, 0, 1, 2.0, 8000, 0),
                self::month('2026-01', 2, 1, 0, 3.0, 9000, 1),
                self::month('2026-02', 0, 0, 0, 0.0, 0, 0),
                self::month('2026-03', 1, 0, 0, 3.0, 15000, 0),
                self::month('2026-04', 1, 1, 1, 2.5, 10001, 0),
                self::month('2026-05', 3, 1, 1, 4.5, 16050, 1),
            ],
            'services' => [
                ['service' => 'recording', 'name' => 'Enregistrement', 'active' => true, 'confirmedBookings' => 5, 'bookedHours' => 9.5, 'revenue' => 340.51, 'revenueCents' => 34051, 'unpricedBookings' => 1],
                ['service' => 'mixing', 'name' => 'Mixage & Mastering', 'active' => true, 'confirmedBookings' => 2, 'bookedHours' => 2.5, 'revenue' => 90.0, 'revenueCents' => 9000, 'unpricedBookings' => 1],
                ['service' => 'production', 'name' => 'Production', 'active' => true, 'confirmedBookings' => 1, 'bookedHours' => 3.0, 'revenue' => 150.0, 'revenueCents' => 15000, 'unpricedBookings' => 0],
            ],
            'upcomingBookings' => [
                ['id' => 9, 'startAt' => '2026-05-20 18:00:00', 'endAt' => '2026-05-20 20:00:00', 'service' => 'recording', 'serviceName' => 'Enregistrement', 'customerName' => 'David Leroy'],
                ['id' => 10, 'startAt' => '2026-05-31 23:00:00', 'endAt' => '2026-05-31 23:30:00', 'service' => 'mixing', 'serviceName' => 'Mixage & Mastering', 'customerName' => 'Bruno Durand'],
                ['id' => 11, 'startAt' => '2026-06-01 00:00:00', 'endAt' => '2026-06-01 01:00:00', 'service' => 'recording', 'serviceName' => 'Enregistrement', 'customerName' => 'Alice Martin'],
                ['id' => 15, 'startAt' => '2026-07-01 10:00:00', 'endAt' => '2026-07-01 11:00:00', 'service' => 'production', 'serviceName' => 'Production', 'customerName' => 'Chloé Petit'],
                ['id' => 16, 'startAt' => '2026-09-01 10:00:00', 'endAt' => '2026-09-01 12:00:00', 'service' => 'recording', 'serviceName' => 'Enregistrement', 'customerName' => 'Chloé Petit'],
            ],
            'popularSlots' => [
                ['dayOfWeek' => 1, 'startHour' => 10, 'endHour' => 11, 'confirmedBookings' => 3],
                ['dayOfWeek' => 1, 'startHour' => 9, 'endHour' => 10, 'confirmedBookings' => 1],
                ['dayOfWeek' => 3, 'startHour' => 18, 'endHour' => 19, 'confirmedBookings' => 1],
                ['dayOfWeek' => 5, 'startHour' => 11, 'endHour' => 12, 'confirmedBookings' => 1],
                ['dayOfWeek' => 7, 'startHour' => 10, 'endHour' => 11, 'confirmedBookings' => 1],
            ],
        ], $this->responseJson());
    }

    public function testExplicitPeriodHasInclusiveBounds(): void
    {
        $admin = $this->seed();

        // Du 15 janvier (la séance du 12 est exclue) au 6 avril inclus (séance du 6 avril à 10:00 comprise, annulation du 7 exclue)
        $this->api('GET', '/admin/stats?from=2026-01-15&to=2026-04-06', $admin);

        $this->assertResponseIsSuccessful();
        $stats = $this->responseJson();
        $this->assertSame(['from' => '2026-01-15', 'to' => '2026-04-06', 'timezone' => 'Europe/Paris'], $stats['period']);
        $this->assertSame([
            'confirmedBookings' => 3,
            'cancelledBookings' => 1,
            'pendingBookings' => 0,
            'unpaidExpiredBookings' => 0,
            'cancellationRate' => 25.0,
            'bookedHours' => 6.5,
            'newCustomers' => 1,
            'unreadMessages' => 2,
            'revenue' => 250.01,
            'revenueCents' => 25001,
            'unpricedBookings' => 1,
            'depositsCollectedCents' => 0,
            'depositsRefundedCents' => 0,
            'depositsNetCents' => 0,
        ], $stats['totals']);
        $this->assertSame([
            self::month('2026-01', 1, 1, 0, 1.0, 0, 1),
            self::month('2026-02', 0, 0, 0, 0.0, 0, 0),
            self::month('2026-03', 1, 0, 0, 3.0, 15000, 0),
            self::month('2026-04', 1, 0, 1, 2.5, 10001, 0),
        ], $stats['monthly']);
        // Les prochaines réservations ne dépendent pas de la période
        $this->assertCount(5, $stats['upcomingBookings']);
        $this->assertSame(9, $stats['upcomingBookings'][0]['id']);
    }

    public function testEmptyDatabaseReturnsZeros(): void
    {
        $admin = $this->createAdmin();

        $this->api('GET', '/admin/stats?from=2026-05-01&to=2026-05-31', $admin);

        $this->assertResponseIsSuccessful();
        $stats = $this->responseJson();
        $this->assertSame(0.0, $stats['totals']['cancellationRate']);
        $this->assertSame(0.0, $stats['totals']['bookedHours']);
        $this->assertSame([self::month('2026-05', 0, 0, 0, 0.0, 0, 0)], $stats['monthly']);
        $this->assertSame(0.0, $stats['totals']['revenue']);
        $this->assertSame(0, $stats['totals']['revenueCents']);
        $this->assertSame(0, $stats['totals']['unpricedBookings']);
        $this->assertSame([0, 0, 0], array_column($stats['services'], 'confirmedBookings'));
        $this->assertSame([0, 0, 0], array_column($stats['services'], 'revenueCents'));
        $this->assertSame([], $stats['upcomingBookings']);
        $this->assertSame([], $stats['popularSlots']);
    }

    public function testServiceBreakdownKeepsInactiveServicesOnlyWhenTheyHaveBookings(): void
    {
        $admin = $this->createAdmin();
        $customer = (int) $this->createUser('client@test.com')->getId()?->toInt();
        $this->createService('karaoke', 'Karaoké', hourlyPriceCents: 2000, displayOrder: 4, active: false);
        $this->createService('archive', 'Ancien service', displayOrder: 5, active: false);
        $this->createService('podcast', 'Podcast', hourlyPriceCents: 0, displayOrder: 6);
        $this->booking($customer, '2026-05-04 10:00', '2026-05-04 11:30', 'karaoke', 'confirmed', 3000);
        $this->booking($customer, '2026-05-05 10:00', '2026-05-05 11:00', 'podcast', 'confirmed', 0);
        // Hors période : n'affiche pas le service inactif
        $this->booking($customer, '2026-04-05 10:00', '2026-04-05 11:00', 'archive', 'confirmed');

        $this->api('GET', '/admin/stats?from=2026-05-01&to=2026-05-31', $admin);

        $this->assertResponseIsSuccessful();
        $stats = $this->responseJson();
        $this->assertSame(['recording', 'mixing', 'production', 'karaoke', 'podcast'], array_column($stats['services'], 'service'));
        $this->assertSame([true, true, true, false, true], array_column($stats['services'], 'active'));
        $this->assertSame([0, 0, 0, 3000, 0], array_column($stats['services'], 'revenueCents'));
        // Séance gratuite (prix 0) : comptée dans le chiffre d'affaires (0 €), pas « sans tarif »
        $this->assertSame(3000, $stats['totals']['revenueCents']);
        $this->assertSame(30.0, $stats['totals']['revenue']);
        $this->assertSame(0, $stats['totals']['unpricedBookings']);
    }

    public function testDepositsAreSplitIntoCollectedAndRefundedAndUnpaidBookingsAreNotCancellations(): void
    {
        $admin = $this->createAdmin();
        $customer = (int) $this->createUser('client@test.com')->getId()?->toInt();
        // Séances de mai, acomptes de 30 % : payé (réservation confirmée), payé puis remboursé (annulée par le studio),
        // payé et conservé (annulée par le client à moins de 48 h), jamais payé (expiré), en attente
        $paid = $this->booking($customer, '2026-05-04 10:00', '2026-05-04 11:00', 'recording', 'confirmed', 5000);
        $refunded = $this->booking($customer, '2026-05-05 10:00', '2026-05-05 11:00', 'recording', 'cancelled', 5000);
        $kept = $this->booking($customer, '2026-05-06 10:00', '2026-05-06 11:00', 'recording', 'cancelled', 4000);
        $expired = $this->booking($customer, '2026-05-07 10:00', '2026-05-07 11:00', 'recording', 'cancelled', 5000);
        $pending = $this->booking($customer, '2026-05-20 10:00', '2026-05-20 11:00', 'recording', 'pending', 5000);
        // Hors période : ignoré
        $outside = $this->booking($customer, '2026-06-04 10:00', '2026-06-04 11:00', 'recording', 'confirmed', 5000);
        $this->payment($paid, 1500, 'paid');
        $this->payment($refunded, 1500, 'refunded');
        $this->payment($kept, 1200, 'paid');
        $this->payment($expired, 1500, 'expired');
        $this->payment($pending, 1500, 'pending');
        $this->payment($outside, 1500, 'paid');

        $this->api('GET', '/admin/stats?from=2026-05-01&to=2026-05-31', $admin);

        $this->assertResponseIsSuccessful();
        $totals = $this->responseJson()['totals'];
        $this->assertSame(1, $totals['confirmedBookings']);
        // La réservation jamais payée n'est pas une annulation
        $this->assertSame(2, $totals['cancelledBookings']);
        $this->assertSame(1, $totals['unpaidExpiredBookings']);
        $this->assertSame(1, $totals['pendingBookings']);
        $this->assertSame(66.7, $totals['cancellationRate']);
        // Chiffre d'affaires inchangé : prix figés des confirmées
        $this->assertSame(5000, $totals['revenueCents']);
        // Acomptes encaissés : 15,00 + 15,00 (remboursé depuis) + 12,00 ; remboursés : 15,00 ; net : 27,00
        $this->assertSame(4200, $totals['depositsCollectedCents']);
        $this->assertSame(1500, $totals['depositsRefundedCents']);
        $this->assertSame(2700, $totals['depositsNetCents']);
        $this->assertSame(
            ['depositsCollectedCents' => 4200, 'depositsRefundedCents' => 1500, 'depositsNetCents' => 2700],
            array_intersect_key($this->responseJson()['monthly'][0], array_flip(['depositsCollectedCents', 'depositsRefundedCents', 'depositsNetCents'])),
        );
    }

    public function testOneYearIsTheMaximumRange(): void
    {
        $admin = $this->createAdmin();

        $this->api('GET', '/admin/stats?from=2025-01-01&to=2025-12-31', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertCount(12, $this->responseJson()['monthly']);

        $this->api('GET', '/admin/stats?from=2025-01-01&to=2026-01-01', $admin);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'La période ne peut pas dépasser un an.'], $this->responseJson());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'mois inexistant' => ['from=2026-13-01', 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.'];
        yield 'jour inexistant' => ['to=2026-02-30', 'Le paramètre "to" doit être une date au format AAAA-MM-JJ.'];
        yield 'mauvais format' => ['from=01/05/2026', 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.'];
        yield 'tableau' => ['from[]=2026-01-01', 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.'];
        yield 'début après la fin' => ['from=2026-05-02&to=2026-05-01', 'La date de début doit être antérieure ou égale à la date de fin.'];
        yield 'début après la fin par défaut' => ['from=2026-06-01', 'La date de début doit être antérieure ou égale à la date de fin.'];
    }

    #[DataProvider('invalidQueries')]
    public function testInvalidPeriodIsRejected(string $queryString, string $message): void
    {
        $admin = $this->createAdmin();

        $this->api('GET', '/admin/stats?'.$queryString, $admin);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => $message], $this->responseJson());
    }

    public function testAnonymousGets401(): void
    {
        $this->api('GET', '/admin/stats');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCustomerGets403(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('GET', '/admin/stats', $customer);

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<string, mixed>
     */
    private static function month(string $month, int $confirmed, int $cancelled, int $newCustomers, float $hours, int $revenueCents, int $unpriced): array
    {
        return [
            'month' => $month,
            'confirmedBookings' => $confirmed,
            'cancelledBookings' => $cancelled,
            'newCustomers' => $newCustomers,
            'bookedHours' => $hours,
            'revenue' => round($revenueCents / 100, 2),
            'revenueCents' => $revenueCents,
            'unpricedBookings' => $unpriced,
            'depositsCollectedCents' => 0,
            'depositsRefundedCents' => 0,
            'depositsNetCents' => 0,
        ];
    }

    /**
     * Jeu de données (heures de Paris). Période par défaut au 15/05/2026 12:00 : 2025-12-01 → 2026-05-31.
     */
    private function seed(): \App\User\Domain\Entity\User
    {
        // Inscriptions : avant la période / 1er décembre 00:30 (= 30 novembre 23:30 UTC) / 1er avril 00:30
        // (= 31 mars 22:30 UTC) / 31 mai 23:30 / 1er juin 00:30 (= 31 mai 22:30 UTC, hors période) / inconnue / admin
        $admin = $this->createAdmin();
        $this->setRegistration($admin->getId()?->toInt(), 'Admin', 'Studio', '2026-02-10 10:00');
        $alice = $this->customer('alice@test.com', 'Alice', 'Martin', '2025-11-30 23:30');
        $bruno = $this->customer('bruno@test.com', 'Bruno', 'Durand', '2025-12-01 00:30');
        $chloe = $this->customer('chloe@test.com', 'Chloé', 'Petit', '2026-04-01 00:30');
        $david = $this->customer('david@test.com', 'David', 'Leroy', '2026-05-31 23:30');
        $this->customer('emma@test.com', 'Emma', 'Roux', '2026-06-01 00:30');
        $this->customer('legacy@test.com', 'Ancien', 'Compte', null);

        // Réservations, numérotées 1 à 17 dans l'ordre d'insertion
        $this->booking($alice, '2025-11-30 22:00', '2025-11-30 23:30', 'recording', 'confirmed', 9999);   // 1 : hors période
        $this->booking($alice, '2025-12-01 09:00', '2025-12-01 11:00', 'recording', 'confirmed', 8000);   // 2 : lundi 9 h, 80,00 €
        $this->booking($bruno, '2026-01-12 10:00', '2026-01-12 12:00', 'mixing', 'confirmed', 9000);      // 3 : lundi 10 h, 90,00 €
        $this->booking($bruno, '2026-01-19 10:30', '2026-01-19 11:30', 'recording', 'confirmed');   // 4 : lundi 10 h, sans tarif
        $this->booking($bruno, '2026-01-20 14:00', '2026-01-20 15:00', 'recording', 'cancelled', 4000);   // 5 : annulée, prix ignoré
        $this->booking($chloe, '2026-03-29 10:00', '2026-03-29 13:00', 'production', 'confirmed', 15000);  // 6 : dimanche, passage à l'heure d'été, 150,00 €
        $this->booking($chloe, '2026-04-06 10:00', '2026-04-06 12:30', 'recording', 'confirmed', 10001);   // 7 : lundi 10 h, 100,01 €
        $this->booking($chloe, '2026-04-07 10:00', '2026-04-07 11:00', 'mixing', 'cancelled', 4500);      // 8 : annulée, prix ignoré
        $this->booking($david, '2026-05-20 18:00', '2026-05-20 20:00', 'recording', 'confirmed', 8000);   // 9 : à venir, 80,00 €
        $this->booking($bruno, '2026-05-31 23:00', '2026-05-31 23:30', 'mixing', 'confirmed');      // 10 : à venir, sans tarif
        $this->booking($alice, '2026-06-01 00:00', '2026-06-01 01:00', 'recording', 'confirmed', 4000);   // 11 : à venir, hors période
        $this->booking($david, '2026-05-16 09:00', '2026-05-16 10:00', 'recording', 'pending', 4000);     // 12 : en attente, prix ignoré
        $this->booking($david, '2026-05-18 10:00', '2026-05-18 11:00', 'recording', 'cancelled', 4000);   // 13 : annulée, pas « à venir »
        $this->booking($alice, '2026-05-15 11:00', '2026-05-15 13:00', 'recording', 'confirmed', 8050);   // 14 : en cours, pas « à venir », 80,50 €
        $this->booking($chloe, '2026-07-01 10:00', '2026-07-01 11:00', 'production', 'confirmed');  // 15 : à venir
        $this->booking($chloe, '2026-09-01 10:00', '2026-09-01 12:00', 'recording', 'confirmed');   // 16 : à venir
        $this->booking($chloe, '2026-10-01 10:00', '2026-10-01 11:00', 'recording', 'confirmed');   // 17 : 6e à venir, hors limite

        // Messages : non lus comptés quelle que soit leur date
        $this->message('2024-01-10 10:00', false);
        $this->message('2026-05-01 10:00', false);
        $this->message('2026-05-02 10:00', true);

        return $admin;
    }

    private function customer(string $email, string $firstName, string $lastName, ?string $registeredAtParis): int
    {
        $id = (int) $this->createUser($email)->getId()?->toInt();
        $this->setRegistration($id, $firstName, $lastName, $registeredAtParis);

        return $id;
    }

    /**
     * Date d'inscription donnée en heure de Paris, stockée comme le fait l'application : dans le fuseau PHP par défaut.
     */
    private function setRegistration(?int $userId, string $firstName, string $lastName, ?string $registeredAtParis): void
    {
        $createdAt = null === $registeredAtParis ? null : (new \DateTimeImmutable($registeredAtParis, new \DateTimeZone('Europe/Paris')))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->format('Y-m-d H:i:s');

        $this->connection()->update('users', ['first_name' => $firstName, 'last_name' => $lastName, 'created_at' => $createdAt], ['id' => $userId]);
    }

    /**
     * $priceCents : prix figé à la réservation (null : service sans tarif à l'époque).
     */
    private function booking(int $userId, string $start, string $end, string $service, string $status, ?int $priceCents = null): Uuid
    {
        $uuid = Uuid::v4();
        $this->connection()->insert('booking', [
            'uuid' => $uuid->toBinary(),
            'user_id' => $userId,
            'start_at' => $start.':00',
            'end_at' => $end.':00',
            'total_time' => (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->format('%H:%I:%S'),
            'service_id' => $this->service($service)->getId()->toBinary(),
            'price_cents' => $priceCents,
            'created_at' => '2025-01-01 00:00:00',
            'status' => $status,
            'cancelled_at' => 'cancelled' === $status ? '2026-05-15 08:00:00' : null,
        ]);

        return $uuid;
    }

    private function payment(Uuid $bookingId, int $amountCents, string $status): void
    {
        $this->connection()->insert('payment', [
            'id' => Uuid::v4()->toBinary(),
            'booking_id' => $bookingId->toBinary(),
            'amount_cents' => $amountCents,
            'status' => $status,
            'checkout_session_id' => 'cs_stats_'.$bookingId->toBase58(),
            'created_at' => '2026-04-01 10:00:00',
            'expires_at' => '2026-04-01 10:30:00',
            'paid_at' => \in_array($status, ['paid', 'refunded'], true) ? '2026-04-01 10:05:00' : null,
            'refunded_at' => 'refunded' === $status ? '2026-05-15 08:00:00' : null,
            'expired_at' => 'expired' === $status ? '2026-04-01 10:30:00' : null,
        ]);
    }

    private function message(string $createdAt, bool $read): void
    {
        $this->connection()->insert('contact_message', [
            'id' => Uuid::v4()->toBinary(),
            'name' => 'Visiteur',
            'email' => 'visiteur@test.com',
            'subject' => 'Question',
            'message' => 'Bonjour',
            'is_read' => $read ? 1 : 0,
            'created_at' => $createdAt.':00',
        ]);
    }

    private function connection(): Connection
    {
        return static::getContainer()->get(Connection::class);
    }
}
