<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Création de réservation (constat E1 de l'audit), créneaux occupés pour le calendrier
 * et annulation (client : POST /api/bookings/{id}/cancel ; studio : DELETE /api/bookings/{id}).
 */
final class BookingApiTest extends ApiTestCase
{
    public function testUserCanBookASession(): void
    {
        $customer = $this->createUser('rappeur@studio.com');

        $this->api('POST', '/api/bookings', $customer, [
            'service' => 1,
            'startAt' => self::futureSlot('14:00'),
            'endAt' => self::futureSlot('15:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertArrayHasKey('id', $this->responseJson());
    }

    public function testAnonymousCannotBook(): void
    {
        $this->api('POST', '/api/bookings', body: [
            'service' => 1,
            'startAt' => self::futureSlot('14:00'),
            'endAt' => self::futureSlot('15:00'),
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testBookingIsAlwaysCreatedForTheAuthenticatedUser(): void
    {
        $attacker = $this->createUser('attaquant@test.com');
        $victim = $this->createUser('victime@test.com');

        $this->api('POST', '/api/bookings', $attacker, [
            'user' => '/api/users/'.$victim->getId(),
            'service' => 1,
            'startAt' => self::futureSlot('10:00'),
            'endAt' => self::futureSlot('11:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->em->clear();
        $booking = $this->em->find(Booking::class, $this->responseJson()['id']);
        $this->assertSame($attacker->getId()->toInt(), $booking->getUserId()->toInt());
    }

    public function testOverlappingSlotIsRefused(): void
    {
        $other = $this->createUser('autre@test.com');
        $customer = $this->createUser('client@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createBooking($other, $day.' 14:00', $day.' 16:00');

        // Chevauchement partiel : 15:00-17:00 contre 14:00-16:00
        $this->api('POST', '/api/bookings', $customer, [
            'service' => 1,
            'startAt' => self::futureSlot('15:00'),
            'endAt' => self::futureSlot('17:00'),
        ]);

        $this->assertResponseStatusCodeSame(409);
    }

    public function testAdjacentSlotIsAccepted(): void
    {
        $other = $this->createUser('autre@test.com');
        $customer = $this->createUser('client@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createBooking($other, $day.' 14:00', $day.' 16:00');

        $this->api('POST', '/api/bookings', $customer, [
            'service' => 1,
            'startAt' => self::futureSlot('16:00'),
            'endAt' => self::futureSlot('17:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidPayloads')]
    public function testInvalidPayloadIsRefused(array $payload): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/api/bookings', $customer, $payload);

        $this->assertResponseStatusCodeSame(400);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'date relative' => [['service' => 1, 'startAt' => '+10 years', 'endAt' => '+10 years 1 hour']];
        yield 'fin avant début' => [['service' => 1, 'startAt' => self::futureSlot('15:00'), 'endAt' => self::futureSlot('14:00')]];
        yield 'date passée' => [['service' => 1, 'startAt' => self::futureSlot('10:00', '-2 days'), 'endAt' => self::futureSlot('11:00', '-2 days')]];
        yield 'service en tableau' => [['service' => [1], 'startAt' => self::futureSlot('10:00'), 'endAt' => self::futureSlot('11:00')]];
        yield 'service inconnu' => [['service' => 99, 'startAt' => self::futureSlot('10:00'), 'endAt' => self::futureSlot('11:00')]];
    }

    public function testBusySlotsContainNoCustomerData(): void
    {
        $other = $this->createUser('autre@test.com');
        $customer = $this->createUser('client@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createBooking($other, $day.' 14:00', $day.' 16:00');

        $this->api('GET', '/api/booking/slots', $customer);

        $this->assertResponseIsSuccessful();
        // Clés exactes : ni id de réservation, ni id / nom / e-mail du client
        $this->assertSame(
            [['startAt' => $day.'T14:00:00', 'endAt' => $day.'T16:00:00', 'service' => 'recording', 'color' => self::RECORDING_COLOR, 'mine' => false]],
            $this->responseJson()
        );
    }

    public function testBusySlotsFlagOnlyTheViewersOwnBookings(): void
    {
        $owner = $this->createUser('proprietaire@test.com');
        $other = $this->createUser('autre@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createBooking($owner, $day.' 10:00', $day.' 11:00', 'mixing');
        $this->createBooking($other, $day.' 14:00', $day.' 16:00', 'production');

        $expected = static fn (bool $ownerIsMine, bool $otherIsMine): array => [
            ['startAt' => $day.'T10:00:00', 'endAt' => $day.'T11:00:00', 'service' => 'mixing', 'color' => self::MIXING_COLOR, 'mine' => $ownerIsMine],
            ['startAt' => $day.'T14:00:00', 'endAt' => $day.'T16:00:00', 'service' => 'production', 'color' => self::PRODUCTION_COLOR, 'mine' => $otherIsMine],
        ];

        // Propriétaire : seul son créneau est "mine"
        $this->api('GET', '/api/booking/slots', $owner);
        $this->assertResponseIsSuccessful();
        $this->assertSame($expected(true, false), $this->responseJson());

        // Autre client : l'inverse
        $this->api('GET', '/api/booking/slots', $other);
        $this->assertSame($expected(false, true), $this->responseJson());

        // Client sans réservation et visiteur anonyme : rien n'est à eux
        $this->api('GET', '/api/booking/slots', $this->createUser('troisieme@test.com'));
        $this->assertSame($expected(false, false), $this->responseJson());
        $this->api('GET', '/api/booking/slots');
        $this->assertResponseIsSuccessful();
        $this->assertSame($expected(false, false), $this->responseJson());

        // L'admin n'est propriétaire d'aucun de ces créneaux
        $this->api('GET', '/api/booking/slots', $this->createAdmin());
        $this->assertSame($expected(false, false), $this->responseJson());
    }

    public function testBusySlotsUseTheCurrentServiceColor(): void
    {
        $customer = $this->createUser('client@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createService('podcast', 'Podcast', displayOrder: 4);
        $this->createBooking($customer, $day.' 10:00', $day.' 11:00', 'podcast');

        $this->api('GET', '/api/booking/slots');

        $this->assertSame([['startAt' => $day.'T10:00:00', 'endAt' => $day.'T11:00:00', 'service' => 'podcast', 'color' => '#94A3B8', 'mine' => false]], $this->responseJson());
    }

    public function testBusySlotsArePublic(): void
    {
        $this->api('GET', '/api/booking/slots');

        $this->assertResponseIsSuccessful();
    }

    public function testCancellingAnUpcomingBookingEmailsTheCustomer(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $booking = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $admin);

        $this->assertResponseStatusCodeSame(204);
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'client@test.com');
        $this->assertEmailHeaderSame($email, 'Subject', sprintf('Annulation de votre réservation #%d - Studio d\'enregistrement', $booking->getNumber()));
        $this->assertEmailHtmlBodyContains($email, 'Enregistrement');
        $this->assertEmailHtmlBodyContains($email, 'par le studio');

        // Annulation logique : la réservation reste, avec son statut et sa date d'annulation
        $this->em->clear();
        $reloaded = $this->em->find(Booking::class, $booking->getNumber());
        $this->assertNotNull($reloaded);
        $this->assertSame(BookingStatus::CANCELLED, $reloaded->getStatus());
        $this->assertNotNull($reloaded->getCancelledAt());
    }

    public function testDeletingAPastBookingSendsNoEmail(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $booking = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

        // Booking::create refuse un créneau passé : on vieillit la réservation directement en base
        $this->em->getConnection()->executeStatement(
            'UPDATE booking SET start_at = :start, end_at = :end WHERE id = :id',
            [
                'start' => (new \DateTimeImmutable('-3 days 10:00'))->format('Y-m-d H:i:s'),
                'end' => (new \DateTimeImmutable('-3 days 11:00'))->format('Y-m-d H:i:s'),
                'id' => $booking->getNumber(),
            ],
        );
        $this->em->clear();

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $admin);

        $this->assertResponseStatusCodeSame(204);
        $this->assertEmailCount(0);
        $this->em->clear();
        $this->assertSame(BookingStatus::CANCELLED, $this->em->find(Booking::class, $booking->getNumber())?->getStatus());
    }

    public function testAdminCannotCancelABookingTwice(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $booking = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $admin);
        $this->assertResponseStatusCodeSame(204);
        $this->assertEmailCount(1);
        $checkpoint = self::emailCheckpoint();

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $admin);
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('Cette réservation est déjà annulée.', $this->responseJson()['message']);
        self::assertEmailCountSince($checkpoint, 0, 'pas de second e-mail');
    }

    public function testCustomerCanCancelOwnBookingMoreThan48HoursAhead(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, '+7 days 10:00', '+7 days 11:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);

        $this->assertResponseStatusCodeSame(200);
        $json = $this->responseJson();
        $this->assertSame($booking->getNumber(), $json['id']);
        $this->assertSame('cancelled', $json['status']);
        $this->assertNotNull($json['cancelledAt']);

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'client@test.com');
        $this->assertEmailHeaderSame($email, 'Subject', sprintf('Confirmation de l\'annulation de votre réservation #%d - Studio d\'enregistrement', $booking->getNumber()));
        $this->assertEmailHtmlBodyContains($email, 'à votre demande');

        // Pas de suppression physique
        $this->em->clear();
        $this->assertSame(BookingStatus::CANCELLED, $this->em->find(Booking::class, $booking->getNumber())?->getStatus());
    }

    public function testCustomerCannotCancelLessThan48HoursAhead(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, '+1 day 10:00', '+1 day 11:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);

        $this->assertResponseStatusCodeSame(409);
        $this->assertStringContainsString('48 h', $this->responseJson()['message']);
        $this->assertEmailCount(0);
        $this->em->clear();
        $this->assertSame(BookingStatus::CONFIRMED, $this->em->find(Booking::class, $booking->getNumber())?->getStatus());
    }

    public function testCustomerCannotCancelSomeoneElsesBooking(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');
        $booking = $this->createBooking($other, '+7 days 10:00', '+7 days 11:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);

        $this->assertResponseStatusCodeSame(403);
        $this->em->clear();
        $this->assertSame(BookingStatus::CONFIRMED, $this->em->find(Booking::class, $booking->getNumber())?->getStatus());
    }

    public function testCustomerCannotCancelTwice(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, '+7 days 10:00', '+7 days 11:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);
        $this->assertResponseStatusCodeSame(200);
        $this->assertEmailCount(1);
        $checkpoint = self::emailCheckpoint();

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('Cette réservation est déjà annulée.', $this->responseJson()['message']);
        self::assertEmailCountSince($checkpoint, 0, 'pas de second e-mail');
    }

    public function testCancellingAnUnknownBookingIsNotFound(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/api/bookings/999999/cancel', $customer);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testCancelledSlotIsFreeAgain(): void
    {
        $first = $this->createUser('premier@test.com');
        $second = $this->createUser('second@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $booking = $this->createBooking($first, $day.' 14:00', $day.' 16:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $first);
        $this->assertResponseStatusCodeSame(200);

        // Le créneau n'est plus grisé dans le calendrier…
        $this->api('GET', '/api/booking/slots');
        $this->assertSame([], $this->responseJson());

        // … et peut être réservé à nouveau (contrôle de chevauchement sous verrou)
        $this->api('POST', '/api/bookings', $second, [
            'service' => 1,
            'startAt' => $day.'T14:00:00',
            'endAt' => $day.'T16:00:00',
        ]);
        $this->assertResponseStatusCodeSame(201);

        $this->api('GET', '/api/booking/slots');
        $this->assertSame([['startAt' => $day.'T14:00:00', 'endAt' => $day.'T16:00:00', 'service' => 'recording', 'color' => self::RECORDING_COLOR, 'mine' => false]], $this->responseJson());
    }

    public function testStatusIsExposedInProfileAndAdminLists(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $kept = $this->createBooking($customer, '+7 days 10:00', '+7 days 11:00');
        $cancelled = $this->createBooking($customer, '+8 days 10:00', '+8 days 11:00');
        $cancelled->cancelByAdmin();
        $this->em->flush();

        $this->api('GET', '/api/bookings/user/'.$customer->getId(), $customer);
        $this->assertResponseIsSuccessful();
        $statuses = array_column($this->responseJson(), 'status', 'id');
        $this->assertSame(['confirmed', 'cancelled'], [$statuses[$kept->getNumber()], $statuses[$cancelled->getNumber()]]);

        $this->api('GET', '/admin/bookings', $admin);
        $this->assertResponseIsSuccessful();
        $rows = array_column($this->responseJson(), null, 'id');
        $this->assertSame('confirmed', $rows[$kept->getNumber()]['status']);
        $this->assertNull($rows[$kept->getNumber()]['cancelledAt']);
        $this->assertSame('cancelled', $rows[$cancelled->getNumber()]['status']);
        $this->assertNotNull($rows[$cancelled->getNumber()]['cancelledAt']);

        $this->api('GET', '/api/bookings/'.$cancelled->getNumber(), $customer);
        $this->assertResponseIsSuccessful();
        $this->assertSame('cancelled', $this->responseJson()['status']);
    }
}
