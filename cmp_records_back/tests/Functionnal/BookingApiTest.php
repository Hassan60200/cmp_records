<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Création de réservation (constat E1 de l'audit) et créneaux occupés pour le calendrier.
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

    #[DataProvider('invalidPayloads')]
    public function testInvalidPayloadIsRefused(array $payload): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/api/bookings', $customer, $payload);

        $this->assertResponseStatusCodeSame(400);
    }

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
        $this->assertSame(
            [['startAt' => $day.'T14:00:00', 'endAt' => $day.'T16:00:00']],
            $this->responseJson()
        );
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
    }
}
