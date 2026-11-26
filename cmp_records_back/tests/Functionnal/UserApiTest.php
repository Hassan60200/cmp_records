<?php

namespace App\Tests\Functionnal;

use App\User\Domain\Entity\User;

/**
 * Parcours du contexte User : inscription, mot de passe oublié, profil, listes admin.
 */
final class UserApiTest extends ApiTestCase
{
    public function testRegistrationRefusesAnEmailAlreadyUsed(): void
    {
        $this->createUser('pris@test.com');

        $this->api('POST', '/api/registration', body: [
            'email' => 'Pris@Test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame('L\'adresse e-mail est déjà utilisée.', $this->responseJson()['message']);
    }

    public function testRegistrationRefusesMissingFields(): void
    {
        $this->api('POST', '/api/registration', body: ['email' => 'x@test.com']);

        $this->assertResponseStatusCodeSame(400);
    }

    public function testRegisteredUserCanLogIn(): void
    {
        $this->api('POST', '/api/registration', body: [
            'email' => 'nouveau@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/api/login', body: ['email' => 'nouveau@test.com', 'password' => self::PASSWORD]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $this->responseJson()['user']['roles']);
    }

    public function testForgotPasswordGivesTheSameAnswerForUnknownEmails(): void
    {
        $this->createUser('client@test.com');

        $this->api('POST', '/forgot/password', body: ['email' => 'client@test.com']);
        $known = $this->client->getResponse()->getContent();
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/forgot/password', body: ['email' => 'inconnu@test.com']);
        $this->assertResponseIsSuccessful();
        $this->assertSame($known, $this->client->getResponse()->getContent());
    }

    public function testPasswordResetFlow(): void
    {
        $user = $this->createUser('client@test.com');
        $this->api('POST', '/forgot/password', body: ['email' => 'client@test.com']);

        $this->em->clear();
        $token = $this->em->find(User::class, $user->getId()->toInt())->getResetToken();
        $this->assertNotNull($token);

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => true], $this->responseJson());

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => 'Nouveau-Mot-De-Passe-1']);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => false], $this->responseJson(), 'jeton à usage unique');

        $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => 'Nouveau-Mot-De-Passe-1']);
        $this->assertResponseIsSuccessful();
    }

    public function testResetWithAnUnknownTokenIsRefused(): void
    {
        $this->api('POST', '/reset/password', body: ['token' => 'inconnu', 'password' => 'x']);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['error' => 'Token invalide ou expiré'], $this->responseJson());
    }

    public function testProfileEditIsSaved(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['firstName' => ' Nouveau ', 'cellPhone' => '0700000000']);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/api/users/'.$customer->getId(), $customer);
        $data = $this->responseJson();
        $this->assertSame('Nouveau', $data['firstName']);
        $this->assertSame('0700000000', $data['cellPhone']);
        $this->assertSame('client@test.com', $data['email']);
        $this->assertArrayNotHasKey('password', $data);
    }

    public function testProfileEditRejectsATooLongPhoneNumber(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['cellPhone' => '06112233445']);

        $this->assertResponseStatusCodeSame(400);
    }

    public function testAdminListsHaveTheExpectedShape(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, '+3 days 10:00', '+3 days 11:30');

        $this->api('GET', '/admin/users', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertSame(['id', 'email', 'firstName', 'lastName', 'roles', 'cellPhone'], array_keys($this->responseJson()[0]));

        $this->api('GET', '/admin/bookings', $admin);
        $this->assertResponseIsSuccessful();
        $booking = $this->responseJson()[0];
        $this->assertSame(['id', 'startAt', 'endAt', 'totalTime', 'createdAt', 'user', 'service'], array_keys($booking));
        $this->assertSame('01:30:00', $booking['totalTime']);
        $this->assertSame('client@test.com', $booking['user']['email']);
        $this->assertSame(['id' => 'recording', 'name' => 'RECORDING'], $booking['service']);
    }
}
