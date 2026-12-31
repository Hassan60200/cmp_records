<?php

namespace App\Tests\Functionnal;

/**
 * Chaque test correspond à un constat de l'audit de sécurité (C2, C3, C4, E4).
 */
final class AccessControlTest extends ApiTestCase
{
    // --- C2 : données des utilisateurs ---

    public function testAnonymousCannotListUsers(): void
    {
        $this->api('GET', '/api/users');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCustomerCannotListUsers(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('GET', '/api/users', $customer);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanListUsers(): void
    {
        $admin = $this->createAdmin();

        $this->api('GET', '/api/users', $admin);

        $this->assertResponseIsSuccessful();
    }

    public function testCustomerCanReadOwnProfileButNotSomeoneElses(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');

        $this->api('GET', '/api/users/'.$customer->getId(), $customer);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/api/users/'.$other->getId(), $customer);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCustomerCannotDeleteAUser(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');

        $this->api('DELETE', '/api/users/'.$other->getId(), $customer);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testUsersCannotBeCreatedThroughApiPlatform(): void
    {
        $this->api('POST', '/api/users', body: ['email' => 'x@test.com']);

        $this->assertContains($this->client->getResponse()->getStatusCode(), [401, 404, 405]);
    }

    // --- C3 : prise de contrôle de compte via la modification du profil ---

    public function testCustomerCannotEditSomeoneElsesProfile(): void
    {
        $attacker = $this->createUser('attaquant@test.com');
        $victim = $this->createUser('victime@test.com');

        $this->api('PATCH', '/api/user/'.$victim->getId(), $attacker, ['email' => 'pirate@test.com']);

        $this->assertResponseStatusCodeSame(403);
        $this->em->clear();
        $this->assertSame('victime@test.com', $this->em->find($victim::class, $victim->getId()->toInt())->getEmail());
    }

    public function testCustomerCanEditOwnProfile(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['firstName' => 'Nouveau']);

        $this->assertResponseIsSuccessful();
    }

    public function testProfileEditRejectsInvalidEmail(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['email' => 'pas-un-email']);

        $this->assertResponseStatusCodeSame(400);
    }

    public function testProfileEditRejectsEmailAlreadyUsed(): void
    {
        $customer = $this->createUser('client@test.com');
        $this->createUser('pris@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['email' => 'pris@test.com']);

        $this->assertResponseStatusCodeSame(400);
    }

    // --- C4 : réservations des autres ---

    public function testCustomerCannotListAllBookings(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('GET', '/api/bookings', $customer);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCustomerCannotReadOrDeleteSomeoneElsesBooking(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');
        $booking = $this->createBooking($other, '+3 days 10:00', '+3 days 11:00');

        $this->api('GET', '/api/bookings/'.$booking->getNumber(), $customer);
        $this->assertResponseStatusCodeSame(403);

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $customer);
        $this->assertResponseStatusCodeSame(403);

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAnonymousCannotCancelABooking(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, '+7 days 10:00', '+7 days 11:00');

        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testOnlyAdminCanDeleteABooking(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $booking = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $customer);
        $this->assertResponseStatusCodeSame(403);

        $this->api('DELETE', '/api/bookings/'.$booking->getNumber(), $admin);
        $this->assertResponseStatusCodeSame(204);
    }

    public function testCustomerCannotReadSomeoneElsesBookingHistory(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');

        $this->api('GET', '/api/bookings/user/'.$customer->getId(), $customer);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/api/bookings/user/'.$other->getId(), $customer);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBookingsCannotBeModifiedThroughApiPlatform(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

        $this->client->request('PATCH', '/api/bookings/'.$booking->getNumber(), [], [], [
            'CONTENT_TYPE' => 'application/merge-patch+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($customer),
        ], json_encode(['startAt' => '2030-01-01T10:00:00'], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(405);
    }

    // --- E4 / C2 : routes d'administration ---

    public function testAdminRoutesAreForAdminsOnly(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();

        foreach (['/admin/users', '/admin/bookings'] as $uri) {
            $this->api('GET', $uri);
            $this->assertResponseStatusCodeSame(401, $uri.' sans token');

            $this->api('GET', $uri, $customer);
            $this->assertResponseStatusCodeSame(403, $uri.' en client');

            $this->api('GET', $uri, $admin);
            $this->assertResponseIsSuccessful($uri.' en admin');
        }
    }

    // --- E2 : plus de doublons sans préfixe /api ---

    public function testUnprefixedBookingRoutesNoLongerExist(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/bookings', $customer, ['service' => 1]);
        $this->assertResponseStatusCodeSame(404);

        $this->api('GET', '/bookings/user/'.$customer->getId(), $customer);
        $this->assertResponseStatusCodeSame(404);
    }
}
