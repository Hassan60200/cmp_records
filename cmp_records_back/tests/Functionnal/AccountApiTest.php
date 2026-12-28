<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;

/**
 * Droits du client sur son compte : PATCH /api/me/password, GET /api/me/export, DELETE /api/me.
 */
final class AccountApiTest extends ApiTestCase
{
    private const FRONT = 'http://localhost:3000';

    // --- Authentification ---

    public function testAccountRoutesRequireAJwt(): void
    {
        foreach ([['PATCH', '/api/me/password'], ['GET', '/api/me/export'], ['DELETE', '/api/me']] as [$method, $uri]) {
            $this->api($method, $uri, body: ['currentPassword' => self::PASSWORD, 'newPassword' => 'x', 'password' => self::PASSWORD]);

            $this->assertResponseStatusCodeSame(401, $method.' '.$uri);
        }
    }

    public function testAForeignOriginIsRefused(): void
    {
        $user = $this->createUser('client@test.com');

        $this->client->request('DELETE', '/api/me', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($user),
            'HTTP_ORIGIN' => 'https://evil.example',
        ], content: json_encode(['password' => self::PASSWORD], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(403);
        $this->assertFalse($this->reloadUser($user)->isDeleted());
    }

    // --- Changement de mot de passe ---

    public function testCustomerChangesTheirPassword(): void
    {
        $user = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/me/password', $user, ['currentPassword' => self::PASSWORD, 'newPassword' => 'Nouveau-Secret-456']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['message' => 'Votre mot de passe a été modifié.'], $this->responseJson());
        $this->assertNull($this->bearerCookie(), 'pas de nouveau cookie : le JWT ne dépend pas du mot de passe');

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('client@test.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Votre mot de passe a été modifié', $email->getSubject());
        $this->assertEmailHtmlBodyContains($email, 'Mot de passe modifié avec succès');

        $this->login('client@test.com', self::PASSWORD);
        $this->assertResponseStatusCodeSame(401);
        $this->login('client@test.com', 'Nouveau-Secret-456');
        $this->assertResponseStatusCodeSame(200);
    }

    public function testAWrongCurrentPasswordIsRefused(): void
    {
        $user = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/me/password', $user, ['currentPassword' => 'mauvais', 'newPassword' => 'Nouveau-Secret-456']);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le mot de passe actuel est incorrect.'], $this->responseJson());
        $this->assertEmailCount(0);
        $this->login('client@test.com', self::PASSWORD);
        $this->assertResponseStatusCodeSame(200);
    }

    /**
     * @param array<string, string>|null $body
     */
    #[DataProvider('invalidPasswordChanges')]
    public function testInvalidPasswordChangesAreRefused(?array $body, string $message): void
    {
        $user = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/me/password', $user, $body);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => $message], $this->responseJson());
        $this->assertEmailCount(0);
    }

    /**
     * @return iterable<string, array{array<string, string>|null, string}>
     */
    public static function invalidPasswordChanges(): iterable
    {
        yield 'corps absent' => [null, 'Le mot de passe actuel et le nouveau mot de passe sont obligatoires.'];
        yield 'nouveau manquant' => [['currentPassword' => self::PASSWORD], 'Le mot de passe actuel et le nouveau mot de passe sont obligatoires.'];
        yield 'nouveau vide (règle de l\'inscription)' => [['currentPassword' => self::PASSWORD, 'newPassword' => ''], '"newPassword" must not be blank.'];
        yield 'identique à l\'actuel' => [['currentPassword' => self::PASSWORD, 'newPassword' => self::PASSWORD], 'Le nouveau mot de passe doit être différent du mot de passe actuel.'];
    }

    public function testChangingThePasswordInvalidatesAPendingResetLink(): void
    {
        $user = $this->createUser('client@test.com');
        $user->requestPasswordReset('jeton-en-cours', new \DateTimeImmutable());
        self::fromContainer(UserRepositoryInterface::class)->save($user);

        $this->api('PATCH', '/api/me/password', $user, ['currentPassword' => self::PASSWORD, 'newPassword' => 'Nouveau-Secret-456']);
        $this->assertResponseStatusCodeSame(200);

        $this->api('POST', '/reset/password', body: ['token' => 'jeton-en-cours', 'password' => 'Pirate-789']);
        $this->assertResponseStatusCodeSame(400);
    }

    public function testPasswordAttemptsAreRateLimitedAcrossBothRoutes(): void
    {
        $user = $this->createUser('client@test.com');

        for ($i = 0; $i < 5; ++$i) {
            $this->api('PATCH', '/api/me/password', $user, ['currentPassword' => 'mauvais', 'newPassword' => 'Nouveau-Secret-456']);
            $this->assertResponseStatusCodeSame(400);
        }

        // Même compteur pour la suppression du compte, même avec le bon mot de passe
        $this->api('DELETE', '/api/me', $user, ['password' => self::PASSWORD]);

        $this->assertResponseStatusCodeSame(429);
        $this->assertTrue($this->client->getResponse()->headers->has('Retry-After'));
        $this->assertStringStartsWith('Trop de tentatives.', $this->responseJson()['message']);
        $this->assertFalse($this->reloadUser($user)->isDeleted());
    }

    // --- Export ---

    public function testExportContainsTheCustomersOwnDataWithoutSecrets(): void
    {
        $user = $this->createUser('client@test.com');
        $other = $this->createUser('autre@test.com');
        $kept = $this->createBooking($user, '+7 days 10:00', '+7 days 12:00');
        $cancelled = $this->createBooking($user, '+8 days 10:00', '+8 days 11:00');
        $cancelled->cancelByAdmin();
        $this->saveBooking($cancelled);
        $this->createBooking($other, '+9 days 10:00', '+9 days 11:00');
        $this->insertContactMessage('Client@Test.COM', 'Question tarifs', '-2 days');
        $this->insertContactMessage('autre@test.com', 'Pas le mien', '-1 day');

        $this->api('GET', '/api/me/export', $user);

        $this->assertResponseStatusCodeSame(200);
        $response = $this->client->getResponse();
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
        $this->assertSame(sprintf('attachment; filename="cmp-records-mes-donnees-%s.json"', $today), $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('application/json', $response->headers->get('Content-Type'));

        $data = $this->responseJson();
        $this->assertSame('Europe/Paris', $data['timezone']);
        $this->assertSame([
            'id' => $user->getId()->toInt(),
            'firstName' => 'Test',
            'lastName' => 'User',
            'email' => 'client@test.com',
            'cellPhone' => '0600000000',
            'roles' => ['ROLE_CUSTOMER'],
            'createdAt' => $user->getCreatedAt()?->format('Y-m-d\TH:i:s'),
        ], $data['profile']);

        $this->assertSame([$kept->getNumber(), $cancelled->getNumber()], array_column($data['bookings'], 'id'));
        $this->assertSame(['confirmed', 'cancelled'], array_column($data['bookings'], 'status'));
        $this->assertSame('recording', $data['bookings'][0]['service']);
        $this->assertSame('Enregistrement', $data['bookings'][0]['serviceLabel']);
        $this->assertSame($kept->getSlot()->getStartAt()->format('Y-m-d\TH:i:s'), $data['bookings'][0]['startAt']);
        $this->assertSame('02:00:00', $data['bookings'][0]['totalTime']);
        $this->assertNull($data['bookings'][0]['cancelledAt']);
        $this->assertNotNull($data['bookings'][1]['cancelledAt']);

        // Message envoyé avec la même adresse, casse différente : rattaché ; celui d'un autre : non
        $this->assertCount(1, $data['contactMessages']);
        $this->assertSame('Question tarifs', $data['contactMessages'][0]['subject']);

        $raw = (string) $response->getContent();
        foreach (['password', 'resetToken', 'reset_token', '$2y$', '$argon'] as $secret) {
            $this->assertStringNotContainsStringIgnoringCase($secret, $raw);
        }
    }

    // --- Suppression du compte ---

    public function testDeletingTheAccount(): void
    {
        $user = $this->createUser('client@test.com');
        $userId = $user->getId()->toInt();
        $day = (new \DateTimeImmutable('+1 day'))->format('Y-m-d');
        // À moins de 48 h : le client ne pourrait pas l'annuler lui-même, la suppression du compte l'annule
        $soon = $this->createBooking($user, $day.' 10:00', $day.' 11:00');
        $later = $this->createBooking($user, '+7 days 14:00', '+7 days 15:00');
        $past = $this->createBooking($user, '+3 days 10:00', '+3 days 11:00');
        $this->agePastBooking($past);
        $this->insertContactMessage('client@test.com', 'Avant inscription', '-30 days');
        $this->insertContactMessage('autre@test.com', 'Pas le mien', '-1 day');

        $this->client->request('DELETE', 'https://localhost/api/me', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($user),
            'HTTP_ORIGIN' => self::FRONT,
        ], content: json_encode(['password' => self::PASSWORD], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(204);
        $cookie = $this->bearerCookie();
        $this->assertNotNull($cookie, 'cookie BEARER supprimé comme au logout');
        $this->assertTrue($cookie->isCleared());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertSame('/', $cookie->getPath());

        // Un e-mail d'annulation par séance à venir, à l'adresse réelle (envoyé avant l'effacement)
        $this->assertEmailCount(2);
        foreach ($this->getMailerMessages() as $email) {
            $this->assertInstanceOf(Email::class, $email);
            $this->assertSame('client@test.com', $email->getTo()[0]->getAddress());
            $this->assertStringStartsWith('Confirmation de l\'annulation de votre réservation #', (string) $email->getSubject());
            $this->assertEmailHtmlBodyContains($email, 'suppression de votre compte');
        }

        // Compte anonymisé, ligne conservée
        $this->em->clear();
        $deleted = $this->reloadUser($user);
        $this->assertTrue($deleted->isDeleted());
        $this->assertSame('deleted-'.$userId.'@account.invalid', $deleted->getEmail());
        $this->assertSame('Compte', $deleted->getFirstName());
        $this->assertSame('', $deleted->getCellPhone());
        $this->assertNotNull($deleted->getCreatedAt());

        // Séances à venir annulées, séance passée conservée telle quelle
        $this->assertSame(BookingStatus::CANCELLED, $this->reloadBooking($soon)->getStatus());
        $this->assertSame(BookingStatus::CANCELLED, $this->reloadBooking($later)->getStatus());
        $this->assertSame(BookingStatus::CONFIRMED, $this->reloadBooking($past)->getStatus());

        // Messages de contact effacés (ceux des autres restent)
        $this->assertSame(['autre@test.com'], $this->em->getConnection()->fetchFirstColumn('SELECT email FROM contact_message'));

        // Créneaux libérés : plus grisés, et réservables par un autre client
        $this->api('GET', '/api/booking/slots');
        $this->assertSame([], $this->responseJson());
        $other = $this->createUser('autre@test.com');
        $this->api('POST', '/api/bookings', $other, ['service' => 1, 'startAt' => $day.'T10:00:00', 'endAt' => $day.'T11:00:00']);
        $this->assertResponseStatusCodeSame(201);

        // Connexion impossible, l'adresse est libre pour une nouvelle inscription
        $this->login('client@test.com', self::PASSWORD);
        $this->assertResponseStatusCodeSame(401);
        $this->api('POST', '/api/registration', body: [
            'firstName' => 'Jean', 'lastName' => 'Dupont', 'email' => 'client@test.com', 'cellPhone' => '0611111111', 'password' => 'Autre-Secret-1',
        ]);
        $this->assertResponseStatusCodeSame(200);
    }

    public function testAStillValidJwtNoLongerGrantsAccessAfterDeletion(): void
    {
        $user = $this->createUser('client@test.com');
        $jwt = $this->tokenFor($user);

        $this->bearerRequest('DELETE', '/api/me', $jwt, ['password' => self::PASSWORD]);
        $this->assertResponseStatusCodeSame(204);

        foreach ([['GET', '/api/users/'.$user->getId()->toInt()], ['GET', '/api/me/export'], ['DELETE', '/api/me']] as [$method, $uri]) {
            $this->bearerRequest($method, $uri, $jwt, ['password' => self::PASSWORD]);
            $this->assertResponseStatusCodeSame(401, $method.' '.$uri);
        }
    }

    public function testAWrongPasswordDoesNotDeleteTheAccount(): void
    {
        $user = $this->createUser('client@test.com');
        $booking = $this->createBooking($user, '+7 days 10:00', '+7 days 11:00');

        $this->api('DELETE', '/api/me', $user, ['password' => 'mauvais']);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le mot de passe actuel est incorrect.'], $this->responseJson());
        $this->assertNull($this->bearerCookie());
        $this->assertEmailCount(0);
        $this->em->clear();
        $this->assertFalse($this->reloadUser($user)->isDeleted());
        $this->assertSame(BookingStatus::CONFIRMED, $this->reloadBooking($booking)->getStatus());

        $this->api('DELETE', '/api/me', $user, []);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le mot de passe est obligatoire pour supprimer le compte.'], $this->responseJson());
    }

    public function testAnAdminCannotDeleteTheirAccountFromTheCustomerArea(): void
    {
        $admin = $this->createAdmin();

        $this->api('DELETE', '/api/me', $admin, ['password' => self::PASSWORD]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(['message' => 'Un compte administrateur ne peut pas être supprimé depuis l\'espace client.'], $this->responseJson());
    }

    public function testNoReminderIsSentAfterDeletion(): void
    {
        $user = $this->createUser('client@test.com');
        $this->createBooking($user, 'tomorrow 10:00 Europe/Paris', 'tomorrow 11:00 Europe/Paris');

        $this->api('DELETE', '/api/me', $user, ['password' => self::PASSWORD]);
        $this->assertResponseStatusCodeSame(204);
        $this->assertEmailCount(1, message: 'e-mail d\'annulation seulement');

        $tester = new CommandTester((new Application(static::$kernel))->find('app:booking:send-reminders'));
        $tester->execute([]);

        $this->assertStringContainsString('0 rappel(s) envoyé(s)', $tester->getDisplay());
    }

    public function testDeletedAccountsStayCountedAsNewCustomersAndLeaveTheUserList(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createUser('client@test.com');

        $this->api('GET', '/admin/stats', $admin);
        $before = $this->responseJson()['totals']['newCustomers'];

        $this->api('DELETE', '/api/me', $user, ['password' => self::PASSWORD]);
        $this->assertResponseStatusCodeSame(204);

        // Date d'inscription conservée : les statistiques passées ne changent pas
        $this->api('GET', '/admin/stats', $admin);
        $this->assertSame($before, $this->responseJson()['totals']['newCustomers']);
        $this->assertSame(1, $before);

        // Plus listé dans l'administration des utilisateurs
        $this->api('GET', '/admin/users', $admin);
        $this->assertSame(['admin@test.com'], array_column($this->responseJson(), 'email'));
    }

    private function login(string $email, string $password): void
    {
        $this->api('POST', '/api/login', body: ['email' => $email, 'password' => $password]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function bearerRequest(string $method, string $uri, string $jwt, array $body): void
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$jwt,
        ], content: json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function bearerCookie(): ?Cookie
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ('BEARER' === $cookie->getName()) {
                return $cookie;
            }
        }

        return null;
    }

    private function insertContactMessage(string $email, string $subject, string $sentAt): void
    {
        $this->em->getConnection()->insert('contact_message', [
            'id' => Uuid::v4()->toBinary(),
            'name' => 'Jean Dupont',
            'email' => $email,
            'phone' => null,
            'subject' => $subject,
            'message' => 'Bonjour, une question.',
            'is_read' => 0,
            'created_at' => (new \DateTimeImmutable($sentAt))->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Booking::create refuse un créneau passé : on vieillit la réservation directement en base.
     */
    private function agePastBooking(Booking $booking): void
    {
        $this->em->getConnection()->executeStatement(
            'UPDATE booking SET start_at = :start, end_at = :end WHERE id = :id',
            [
                'start' => (new \DateTimeImmutable('-3 days 10:00'))->format('Y-m-d H:i:s'),
                'end' => (new \DateTimeImmutable('-3 days 11:00'))->format('Y-m-d H:i:s'),
                'id' => $booking->getNumber(),
            ],
        );
        $this->em->clear();
    }

    private function saveBooking(Booking $booking): void
    {
        self::fromContainer(BookingRepositoryInterface::class)->save($booking);
    }

    private function reloadUser(User $user): User
    {
        $this->em->clear();

        return $this->em->find(User::class, $user->getId()->toInt()) ?? throw new \LogicException('Compte introuvable.');
    }

    private function reloadBooking(Booking $booking): Booking
    {
        return $this->em->find(Booking::class, $booking->getNumber()) ?? throw new \LogicException('Réservation introuvable.');
    }
}
