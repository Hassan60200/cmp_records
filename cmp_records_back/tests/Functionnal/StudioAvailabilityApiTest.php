<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\User\Domain\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Horaires d'ouverture et fermetures du studio : refus des réservations hors horaires / sur une fermeture / hors
 * grille (400), routes admin (401 / 403), calendrier public GET /api/booking/availability.
 * Horaires par défaut (base de test sans migrations) : 09:00-22:00 tous les jours.
 */
final class StudioAvailabilityApiTest extends ApiTestCase
{
    private const FRONT = 'http://localhost:3000';

    private string $day;

    protected function setUp(): void
    {
        parent::setUp();
        $this->day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
    }

    // --- Réservation et politique d'ouverture ---

    #[DataProvider('slotsOutsideOpeningHours')]
    public function testBookingOutsideOpeningHoursIsRefused(string $start, string $end, string $message): void
    {
        $this->book($this->createUser('client@test.com'), $start, $end);

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString($message, $this->responseJson()['message']);
        $this->assertSame(0, $this->em->getRepository(Booking::class)->count([]));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function slotsOutsideOpeningHours(): iterable
    {
        yield 'avant l\'ouverture' => ['08:00', '10:00', 'en dehors des horaires d\'ouverture du studio'];
        yield 'après la fermeture' => ['21:30', '22:30', '(09:00 - 22:00)'];
        yield 'hors grille de 30 min' => ['14:15', '15:15', 'tranches de 30 minutes'];
    }

    public function testBookingOnOpeningHoursBoundsIsAccepted(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->book($customer, '09:00', '10:00');
        $this->assertResponseStatusCodeSame(201);

        $this->book($customer, '21:00', '22:00');
        $this->assertResponseStatusCodeSame(201);
    }

    public function testBookingOnAClosedDayIsRefused(): void
    {
        $admin = $this->createAdmin();
        $dayOfWeek = (int) (new \DateTimeImmutable($this->day))->format('N');

        $this->adminWrite('PUT', '/admin/opening-hours', $admin, ['days' => self::week(closedDay: $dayOfWeek)]);
        $this->assertResponseIsSuccessful();

        $this->book($this->createUser('client@test.com'), '14:00', '15:00');

        $this->assertResponseStatusCodeSame(400);
        $this->assertMatchesRegularExpression('/^Le studio est fermé le (lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\.$/', $this->responseJson()['message']);
    }

    public function testBookingOnAClosureIsRefusedThenAcceptedOnceTheClosureIsDeleted(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');

        $this->adminWrite('POST', '/admin/closures', $admin, [
            'allDay' => false,
            'startAt' => $this->day.'T13:00:00',
            'endAt' => $this->day.'T18:00:00',
            'reason' => 'maintenance',
            'comment' => 'Changement de la console',
        ]);
        $this->assertResponseStatusCodeSame(201);
        $closureId = $this->responseJson()['closure']['id'];

        $this->book($customer, '17:30', '19:00');
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('(Maintenance) : choisissez un autre créneau.', $this->responseJson()['message']);

        // Fin de la fermeture = début de la séance : autorisé
        $this->book($customer, '18:00', '19:00');
        $this->assertResponseStatusCodeSame(201);

        $this->adminWrite('DELETE', '/admin/closures/'.$closureId, $admin);
        $this->assertResponseStatusCodeSame(204);

        $this->book($customer, '14:00', '15:00');
        $this->assertResponseStatusCodeSame(201);
    }

    public function testBookingOnAFullDayClosureIsRefused(): void
    {
        $admin = $this->createAdmin();

        $this->adminWrite('POST', '/admin/closures', $admin, ['allDay' => true, 'startDate' => $this->day, 'reason' => 'public_holiday']);
        $this->assertResponseStatusCodeSame(201);

        $this->book($this->createUser('client@test.com'), '10:00', '11:00');

        $this->assertResponseStatusCodeSame(400);
        $date = (new \DateTimeImmutable($this->day))->format('d/m/Y');
        $this->assertSame("Le studio est fermé le $date (Jour férié) : choisissez un autre créneau.", $this->responseJson()['message']);
    }

    // --- Administration des fermetures ---

    public function testCreatingAClosureListsConfirmedBookingsWithoutCancellingThem(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $inside = $this->createBooking($customer, $this->day.' 10:00', $this->day.' 12:00');
        $cancelled = $this->createBooking($customer, $this->day.' 14:00', $this->day.' 15:00');
        $cancelled->cancelByAdmin();
        $this->em->flush();
        $nextDay = (new \DateTimeImmutable($this->day.' +1 day'))->format('Y-m-d');
        $this->createBooking($customer, $nextDay.' 10:00', $nextDay.' 11:00');

        $this->adminWrite('POST', '/admin/closures', $admin, [
            'allDay' => true,
            'startDate' => $this->day,
            'endDate' => $this->day,
            'reason' => 'vacation',
            'comment' => 'Congés',
        ]);

        $this->assertResponseStatusCodeSame(201);
        $json = $this->responseJson();
        $this->assertSame($this->day.'T00:00:00', $json['closure']['startAt']);
        $this->assertSame($nextDay.'T00:00:00', $json['closure']['endAt']);
        $this->assertSame($this->day, $json['closure']['startDate']);
        $this->assertSame($this->day, $json['closure']['endDate']);
        $this->assertSame(['vacation', 'Congés', 'Congés'], [$json['closure']['reason'], $json['closure']['reasonLabel'], $json['closure']['comment']]);
        $this->assertSame([$inside->getNumber()], array_column($json['conflictingBookings'], 'id'));
        $this->assertSame('client@test.com', $json['conflictingBookings'][0]['user']['email']);
        $this->assertSame('confirmed', $json['conflictingBookings'][0]['status']);

        // Pas d'annulation automatique
        $this->em->clear();
        $this->assertSame(BookingStatus::CONFIRMED, $this->em->getRepository(Booking::class)->findOneBy(['number' => $inside->getNumber()])->getStatus());

        $this->api('GET', '/admin/closures', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $this->responseJson());
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidClosures')]
    public function testInvalidClosureIsRefused(array $payload): void
    {
        $this->adminWrite('POST', '/admin/closures', $this->createAdmin(), $payload);

        $this->assertResponseStatusCodeSame(400);
        $this->assertIsString($this->responseJson()['message']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidClosures(): iterable
    {
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $past = (new \DateTimeImmutable('-2 days'))->format('Y-m-d');

        yield 'motif inconnu' => [['allDay' => true, 'startDate' => $day, 'reason' => 'sieste']];
        yield 'motif absent' => [['allDay' => true, 'startDate' => $day]];
        yield 'fin avant début' => [['startAt' => $day.'T18:00:00', 'endAt' => $day.'T13:00:00', 'reason' => 'maintenance']];
        yield 'dernier jour avant le premier' => [['allDay' => true, 'startDate' => $day, 'endDate' => $past, 'reason' => 'vacation']];
        yield 'entièrement passée' => [['allDay' => true, 'startDate' => $past, 'reason' => 'vacation']];
        yield 'date inexistante' => [['allDay' => true, 'startDate' => '2030-02-30', 'reason' => 'vacation']];
        yield 'format horaire' => [['startAt' => $day.' 13:00', 'endAt' => $day.'T18:00:00', 'reason' => 'maintenance']];
    }

    public function testDeletingAnUnknownClosureReturns404(): void
    {
        $admin = $this->createAdmin();

        $this->adminWrite('DELETE', '/admin/closures/3f1c2b9e-0a4d-4f7e-9b1a-2c3d4e5f6a7b', $admin);
        $this->assertResponseStatusCodeSame(404);

        $this->adminWrite('DELETE', '/admin/closures/pas-un-uuid', $admin);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testClosureFromAForeignOriginIsRefused(): void
    {
        $this->client->request('POST', '/admin/closures', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($this->createAdmin()),
            'HTTP_ORIGIN' => 'https://evil.example',
        ], content: json_encode(['allDay' => true, 'startDate' => $this->day, 'reason' => 'vacation'], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Administration des horaires ---

    public function testAdminReadsAndReplacesOpeningHours(): void
    {
        $admin = $this->createAdmin();

        $this->api('GET', '/admin/opening-hours', $admin);
        $this->assertResponseIsSuccessful();
        $json = $this->responseJson();
        $this->assertSame('Europe/Paris', $json['timezone']);
        $this->assertSame(30, $json['slotMinutes']);
        $this->assertSame(['dayOfWeek' => 1, 'day' => 'lundi', 'open' => true, 'opensAt' => '09:00', 'closesAt' => '22:00'], $json['days'][0]);
        $this->assertCount(7, $json['days']);

        $this->adminWrite('PUT', '/admin/opening-hours', $admin, ['days' => self::week(closedDay: 7, saturdayCloses: '24:00')]);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/admin/opening-hours', $admin);
        $days = $this->responseJson()['days'];
        $this->assertFalse($days[6]['open']);
        $this->assertSame('24:00', $days[5]['closesAt']);
    }

    /**
     * @param array<mixed> $payload
     */
    #[DataProvider('invalidWeeks')]
    public function testInvalidOpeningHoursAreRefused(array $payload): void
    {
        $admin = $this->createAdmin();

        $this->adminWrite('PUT', '/admin/opening-hours', $admin, $payload);

        $this->assertResponseStatusCodeSame(400);
        $this->assertIsString($this->responseJson()['message']);

        // Rien n'a changé
        $this->api('GET', '/admin/opening-hours', $admin);
        $this->assertSame('09:00', $this->responseJson()['days'][0]['opensAt']);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidWeeks(): iterable
    {
        $week = self::week();

        yield 'six jours' => [['days' => \array_slice($week, 0, 6)]];
        yield 'jour en double' => [['days' => [...\array_slice($week, 0, 6), $week[0]]]];
        yield 'fermeture avant ouverture' => [['days' => [['dayOfWeek' => 1, 'open' => true, 'opensAt' => '22:00', 'closesAt' => '09:00'], ...\array_slice($week, 1)]]];
        yield 'hors grille' => [['days' => [['dayOfWeek' => 1, 'open' => true, 'opensAt' => '09:10', 'closesAt' => '22:00'], ...\array_slice($week, 1)]]];
        yield 'jour 8' => [['days' => [['dayOfWeek' => 8, 'open' => true, 'opensAt' => '09:00', 'closesAt' => '22:00'], ...\array_slice($week, 1)]]];
        yield 'open en chaîne' => [['days' => [['dayOfWeek' => 1, 'open' => 'oui', 'opensAt' => '09:00', 'closesAt' => '22:00'], ...\array_slice($week, 1)]]];
        yield 'sans days' => [$week];
    }

    #[DataProvider('adminRoutes')]
    public function testAdminRoutesRequireAuthentication(string $method, string $uri): void
    {
        $this->api($method, $uri, body: []);

        $this->assertResponseStatusCodeSame(401);
    }

    #[DataProvider('adminRoutes')]
    public function testAdminRoutesAreForbiddenToCustomers(string $method, string $uri): void
    {
        $this->api($method, $uri, $this->createUser('client@test.com'), []);

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<int, array{string, string}>
     */
    public static function adminRoutes(): iterable
    {
        yield ['GET', '/admin/opening-hours'];
        yield ['PUT', '/admin/opening-hours'];
        yield ['GET', '/admin/closures'];
        yield ['POST', '/admin/closures'];
        yield ['DELETE', '/admin/closures/3f1c2b9e-0a4d-4f7e-9b1a-2c3d4e5f6a7b'];
    }

    // --- Calendrier public ---

    public function testPublicAvailabilityListsHoursAndClosuresOfThePeriod(): void
    {
        $admin = $this->createAdmin();
        $this->adminWrite('POST', '/admin/closures', $admin, [
            'startAt' => $this->day.'T13:00:00',
            'endAt' => $this->day.'T18:00:00',
            'reason' => 'maintenance',
            'comment' => 'Note interne',
        ]);
        $to = (new \DateTimeImmutable($this->day.' +1 day'))->format('Y-m-d');

        $this->api('GET', '/api/booking/availability?from='.$this->day.'&to='.$to);

        $this->assertResponseIsSuccessful();
        $json = $this->responseJson();
        $this->assertSame(['from' => $this->day, 'to' => $to, 'timezone' => 'Europe/Paris'], $json['period']);
        $this->assertSame(30, $json['slotMinutes']);
        $this->assertCount(7, $json['openingHours']);
        $this->assertSame([$this->day, $to], array_column($json['days'], 'date'));
        $this->assertSame(
            ['date' => $this->day, 'dayOfWeek' => (int) (new \DateTimeImmutable($this->day))->format('N'), 'open' => true, 'opensAt' => '09:00', 'closesAt' => '22:00'],
            $json['days'][0],
        );
        // Ni id ni commentaire interne côté public
        $this->assertSame([[
            'startAt' => $this->day.'T13:00:00',
            'endAt' => $this->day.'T18:00:00',
            'allDay' => false,
            'reason' => 'maintenance',
            'reasonLabel' => 'Maintenance',
        ]], $json['closures']);

        // Hors période : la fermeture n'apparaît pas
        $this->api('GET', '/api/booking/availability?from='.$to.'&to='.$to);
        $this->assertSame([], $this->responseJson()['closures']);
    }

    public function testPublicAvailabilityDefaultsToThreeMonthsFromToday(): void
    {
        $this->api('GET', '/api/booking/availability');

        $this->assertResponseIsSuccessful();
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
        $this->assertSame($today->format('Y-m-d'), $this->responseJson()['period']['from']);
        $this->assertSame($today->modify('+3 months -1 day')->format('Y-m-d'), $this->responseJson()['period']['to']);
    }

    #[DataProvider('invalidPeriods')]
    public function testPublicAvailabilityRejectsInvalidPeriods(string $query): void
    {
        $this->api('GET', '/api/booking/availability?'.$query);

        $this->assertResponseStatusCodeSame(400);
        $this->assertIsString($this->responseJson()['message']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPeriods(): iterable
    {
        yield 'plus de 3 mois' => ['from=2030-01-01&to=2030-04-01'];
        yield 'inversée' => ['from=2030-01-02&to=2030-01-01'];
        yield 'format' => ['from=01/01/2030'];
        yield 'date inexistante' => ['to=2030-02-30'];
    }

    private function book(User $customer, string $start, string $end): void
    {
        $this->api('POST', '/api/bookings', $customer, [
            'service' => 'recording',
            'startAt' => $this->day.'T'.$start.':00',
            'endAt' => $this->day.'T'.$end.':00',
        ]);
    }

    /**
     * Écriture admin comme le ferait le front : JWT + en-tête Origin du front (anti-CSRF).
     *
     * @param array<mixed>|null $body
     */
    private function adminWrite(string $method, string $uri, User $admin, ?array $body = null): void
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($admin),
            'HTTP_ORIGIN' => self::FRONT,
        ], content: null === $body ? null : json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<array{dayOfWeek: int, open: bool, opensAt: string, closesAt: string}>
     */
    private static function week(?int $closedDay = null, string $saturdayCloses = '22:00'): array
    {
        return array_map(static fn (int $day): array => [
            'dayOfWeek' => $day,
            'open' => $day !== $closedDay,
            'opensAt' => '09:00',
            'closesAt' => 6 === $day ? $saturdayCloses : '22:00',
        ], range(1, 7));
    }
}
