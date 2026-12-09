<?php

namespace App\Tests\Functionnal;

use App\User\Domain\Entity\User;
use Symfony\Component\Mime\Email;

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

    public function testRegistrationSendsAWelcomeEmail(): void
    {
        $this->api('POST', '/api/registration', body: [
            'email' => 'Bienvenue@Test.com',
            'password' => self::PASSWORD,
            'firstName' => 'Nouveau',
            'lastName' => 'Client',
            'cellPhone' => '0611223344',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'bienvenue@test.com');
        $this->assertEmailHeaderSame($email, 'Subject', 'Bienvenue chez CMP Records');
        $this->assertEmailHtmlBodyContains($email, 'Bonjour Nouveau');
        $this->assertEmailHtmlBodyContains($email, static::getContainer()->getParameter('app.frontend_url').'/booking');
    }

    public function testRefusedRegistrationSendsNoEmail(): void
    {
        $this->createUser('pris@test.com');

        $this->api('POST', '/api/registration', body: [
            'email' => 'pris@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertEmailCount(0);
    }

    public function testRegistrationStoresTheNormalizedPhoneNumber(): void
    {
        $this->api('POST', '/api/registration', body: [
            'email' => 'tel@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '06 12 34 56 78',
        ]);

        $this->assertResponseIsSuccessful();

        $this->em->clear();
        $stored = $this->em->getConnection()->fetchOne('SELECT cell_phone FROM users WHERE email = ?', ['tel@test.com']);
        $this->assertSame('0612345678', $stored);
    }

    public function testRegistrationRejectsAnInvalidPhoneNumber(): void
    {
        $this->api('POST', '/api/registration', body: [
            'email' => 'tel@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '+44 7911 123456',
        ]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(
            'Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).',
            $this->responseJson()['message'],
        );
        $this->assertFalse(
            $this->em->getConnection()->fetchOne('SELECT id FROM users WHERE email = ?', ['tel@test.com']),
            'aucun compte créé',
        );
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

        $token = $this->resetTokenFromLastEmail();

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => true], $this->responseJson());

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => 'Nouveau-Mot-De-Passe-1']);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => false], $this->responseJson(), 'jeton à usage unique');

        $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => 'Nouveau-Mot-De-Passe-1']);
        $this->assertResponseIsSuccessful();
    }

    public function testResetTokenIsStoredHashed(): void
    {
        $user = $this->createUser('client@test.com');
        $this->api('POST', '/forgot/password', body: ['email' => 'client@test.com']);
        $token = $this->resetTokenFromLastEmail();

        $this->em->clear();
        $stored = $this->em->find(User::class, $user->getId()->toInt())->getResetTokenHash();
        $this->assertNotSame($token, $stored, 'le jeton en clair n\'est pas en base');
        $this->assertSame(hash('sha256', $token), $stored);
        $raw = $this->em->getConnection()->fetchOne('SELECT reset_token_hash FROM users WHERE id = ?', [$user->getId()->toInt()]);
        $this->assertSame(hash('sha256', $token), $raw);

        // Avec une fuite de la base, l'empreinte ne permet pas de réinitialiser le mot de passe
        $this->api('GET', '/verify/'.$stored);
        $this->assertSame(['valid' => false], $this->responseJson());
        $this->api('POST', '/reset/password', body: ['token' => $stored, 'password' => 'Nouveau-Mot-De-Passe-1']);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['error' => 'Token invalide ou expiré'], $this->responseJson());

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => 'Nouveau-Mot-De-Passe-1']);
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

    public function testProfileEditNormalizesThePhoneNumber(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['cellPhone' => '+33 7 00 00 00 01']);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/api/users/'.$customer->getId(), $customer);
        $this->assertSame('0700000001', $this->responseJson()['cellPhone']);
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
        // Champs historiques dans le même ordre, puis les champs ajoutés
        $this->assertSame(
            ['id', 'email', 'firstName', 'lastName', 'roles', 'cellPhone', 'createdAt', 'bookingsCount', 'cancelledBookingsCount',
                'origin', 'invitationPending', 'invitationExpiresAt', 'invitationExpired'],
            array_keys($this->responseJson()[0]),
        );

        $this->api('GET', '/admin/bookings', $admin);
        $this->assertResponseIsSuccessful();
        $booking = $this->responseJson()[0];
        $this->assertSame(['id', 'startAt', 'endAt', 'totalTime', 'createdAt', 'status', 'cancelledAt', 'user', 'service', 'priceCents'], array_keys($booking));
        $this->assertSame('confirmed', $booking['status']);
        $this->assertSame('01:30:00', $booking['totalTime']);
        $this->assertSame('client@test.com', $booking['user']['email']);
        // "id" et "name" : contrat historique (slug et code en majuscules de l'ancienne énumération) ; "label" : nom du service
        $this->assertSame(['id' => 'recording', 'name' => 'RECORDING', 'slug' => 'recording', 'label' => 'Enregistrement'], $booking['service']);
        $this->assertNull($booking['priceCents'], 'service sans tarif');
    }

    public function testAdminUserListShowsRegistrationDateAndBookingCounts(): void
    {
        $admin = $this->createAdmin();
        $legacy = $this->createUser('ancien@test.com');
        $customer = $this->createUser('client@test.com');
        $idle = $this->createUser('sans-resa@test.com');

        $connection = $this->em->getConnection();
        // Compte antérieur à l'enregistrement de la date d'inscription
        $connection->update('users', ['created_at' => null], ['id' => $legacy->getId()?->toInt()]);
        // Date stockée telle quelle (fuseau PHP par défaut, Europe/Paris sous Docker), relue sans conversion
        $connection->update('users', ['created_at' => '2026-03-01 14:30:00'], ['id' => $customer->getId()?->toInt()]);

        // client : 2 confirmées, 1 en attente d'acompte, 2 annulées ; ancien : 1 annulée seulement
        $this->createBooking($customer, '+2 days 10:00', '+2 days 11:00');
        // Séance passée (création dans le passé refusée par le domaine : dates reculées en SQL)
        $past = $this->createBooking($customer, '+8 days 10:00', '+8 days 11:00');
        $pending = $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');
        $cancelled = [
            $this->createBooking($customer, '+4 days 10:00', '+4 days 11:00'),
            $this->createBooking($customer, '+5 days 10:00', '+5 days 11:00'),
            $this->createBooking($legacy, '+6 days 10:00', '+6 days 11:00'),
        ];
        $connection->update('booking', ['start_at' => '2026-01-05 10:00:00', 'end_at' => '2026-01-05 11:00:00'], ['uuid' => $past->getId()->toBinary()]);
        $connection->update('booking', ['status' => 'pending'], ['uuid' => $pending->getId()->toBinary()]);
        foreach ($cancelled as $booking) {
            $connection->update('booking', ['status' => 'cancelled', 'cancelled_at' => '2026-01-01 10:00:00'], ['uuid' => $booking->getId()->toBinary()]);
        }

        // Nouvelle inscription par l'API : date d'inscription renseignée
        $before = new \DateTimeImmutable('-1 second');
        $this->api('POST', '/api/registration', body: [
            'email' => 'nouveau@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);
        $this->assertResponseIsSuccessful();
        $after = new \DateTimeImmutable('+1 second');

        $this->api('GET', '/admin/users', $admin);
        $this->assertResponseIsSuccessful();
        $users = array_column($this->responseJson(), null, 'email');
        $this->assertSame(['admin@test.com', 'ancien@test.com', 'client@test.com', 'sans-resa@test.com', 'nouveau@test.com'], array_keys($users));

        $this->assertNull($users['ancien@test.com']['createdAt']);
        $this->assertSame(0, $users['ancien@test.com']['bookingsCount']);
        $this->assertSame(1, $users['ancien@test.com']['cancelledBookingsCount']);

        $this->assertSame('2026-03-01 14:30:00', $users['client@test.com']['createdAt']);
        $this->assertSame(3, $users['client@test.com']['bookingsCount'], 'confirmées et en attente, passées comprises');
        $this->assertSame(2, $users['client@test.com']['cancelledBookingsCount']);

        $this->assertSame(0, $users['sans-resa@test.com']['bookingsCount']);
        $this->assertSame(0, $users['sans-resa@test.com']['cancelledBookingsCount']);
        $this->assertSame(0, $users['admin@test.com']['bookingsCount']);
        // Rôles identiques à User::getRoles (ROLE_USER ajouté), comme avant
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_ADMIN', 'ROLE_USER'], $users['admin@test.com']['roles']);
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $users['client@test.com']['roles']);

        $registeredAt = $users['nouveau@test.com']['createdAt'];
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $registeredAt);
        $this->assertGreaterThanOrEqual($before->format('Y-m-d H:i:s'), $registeredAt);
        $this->assertLessThanOrEqual($after->format('Y-m-d H:i:s'), $registeredAt);
        $this->assertSame(0, $users['nouveau@test.com']['bookingsCount']);

        // GET /api/users (API Platform) garde sa forme : les champs de la liste admin n'y sont pas ajoutés
        $this->api('GET', '/api/users', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertArrayNotHasKey('bookingsCount', $this->responseJson()[0]);
        $this->assertArrayNotHasKey('createdAt', $this->responseJson()[0]);
    }

    /**
     * Jeton en clair lu dans le lien de l'e-mail « mot de passe oublié » envoyé par la dernière requête.
     */
    private function resetTokenFromLastEmail(): string
    {
        $this->assertEmailCount(1);
        $message = self::getMailerMessage();
        $this->assertInstanceOf(Email::class, $message);
        $html = (string) $message->getHtmlBody();
        $this->assertMatchesRegularExpression('/token=([a-f0-9]{64})/', $html);
        preg_match('/token=([a-f0-9]{64})/', $html, $matches);

        return $matches[1];
    }
}
