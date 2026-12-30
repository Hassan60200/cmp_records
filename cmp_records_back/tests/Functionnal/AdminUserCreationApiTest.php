<?php

namespace App\Tests\Functionnal;

use App\User\Domain\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Mime\Email;

/**
 * Comptes clients créés par le studio : POST /admin/users, POST /admin/users/{id}/resend-invitation, définition du
 * mot de passe avec le lien d'invitation (POST /reset/password), connexion, liste admin.
 */
final class AdminUserCreationApiTest extends ApiTestCase
{
    private const NEW_PASSWORD = 'Mot-De-Passe-Choisi-1';

    private ?User $admin = null;

    public function testRoutesRequireAnAdmin(): void
    {
        $customer = $this->createUser('inscrit@test.com');
        $target = $this->createdCustomerId();

        foreach (['/admin/users', '/admin/users/'.$target.'/resend-invitation'] as $uri) {
            $this->api('POST', $uri, body: self::body());
            $this->assertResponseStatusCodeSame(401, $uri);

            $this->api('POST', $uri, $customer, self::body('autre@test.com'));
            $this->assertResponseStatusCodeSame(403, $uri);
        }
        $this->assertSame(0, (int) $this->db()->fetchOne('SELECT COUNT(*) FROM users WHERE email = ?', ['autre@test.com']));
    }

    public function testWriteFromAForeignOriginIsRefused(): void
    {
        $admin = $this->adminUser();
        $this->client->request('POST', '/admin/users', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($admin),
            'HTTP_ORIGIN' => 'https://evil.example',
        ], content: (string) json_encode(self::body()));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreatesACustomerAndSendsTheInvitation(): void
    {
        $admin = $this->adminUser();
        $before = new \DateTimeImmutable('-1 second');

        $this->api('POST', '/admin/users', $admin, [
            'firstName' => ' Jeanne ',
            'lastName' => 'Martin',
            'email' => 'Jeanne.Martin@Test.com',
            'phone' => '+33 6 12 34 56 78',
        ]);

        $this->assertResponseStatusCodeSame(201);
        $json = $this->responseJson();
        $this->assertSame(
            ['message', 'invitationSent', 'id', 'email', 'firstName', 'lastName', 'roles', 'cellPhone', 'createdAt', 'bookingsCount',
                'cancelledBookingsCount', 'origin', 'invitationPending', 'invitationExpiresAt', 'invitationExpired'],
            array_keys($json),
        );
        $this->assertTrue($json['invitationSent']);
        $this->assertSame('jeanne.martin@test.com', $json['email']);
        $this->assertSame('Jeanne', $json['firstName']);
        $this->assertSame('0612345678', $json['cellPhone'], 'téléphone normalisé comme à l\'inscription');
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $json['roles']);
        $this->assertSame('admin', $json['origin']);
        $this->assertTrue($json['invitationPending']);
        $this->assertFalse($json['invitationExpired']);
        $this->assertSame(0, $json['bookingsCount']);
        $expiresAt = new \DateTimeImmutable($json['invitationExpiresAt']);
        $this->assertGreaterThanOrEqual($before->modify('+7 days')->format('Y-m-d H:i:s'), $expiresAt->format('Y-m-d H:i:s'));
        $this->assertLessThanOrEqual((new \DateTimeImmutable('+7 days +1 second'))->format('Y-m-d H:i:s'), $expiresAt->format('Y-m-d H:i:s'));
        foreach (['password', 'resetToken', 'resetTokenHash', 'token'] as $sensitive) {
            $this->assertArrayNotHasKey($sensitive, $json);
        }

        // En base : rôle client, origine admin, aucun mot de passe, seule l'empreinte du jeton
        $row = $this->db()->fetchAssociative('SELECT roles, origin, password, reset_token_hash, created_at FROM users WHERE id = ?', [$json['id']]);
        $this->assertIsArray($row);
        $this->assertSame(['ROLE_CUSTOMER'], json_decode($row['roles'], true));
        $this->assertSame('admin', $row['origin']);
        $this->assertNull($row['password']);
        $this->assertNotNull($row['created_at']);

        // E-mail d'invitation
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertEmailAddressContains($email, 'To', 'jeanne.martin@test.com');
        $this->assertEmailHeaderSame($email, 'Subject', 'Votre compte a été créé');
        $frontend = self::stringParameter('app.frontend_url');
        $html = (string) $email->getHtmlBody();
        $this->assertMatchesRegularExpression('#'.preg_quote($frontend, '#').'/reset-password\?token=[a-f0-9]{64}(&|&amp;)invitation=1"#', $html);
        $this->assertStringContainsString($frontend.'/confidentialite', $html);
        $this->assertStringContainsString('Bonjour Jeanne', $html);
        $this->assertStringContainsString($expiresAt->format('d/m/Y à H:i'), $html);
        $token = $this->tokenFromLastEmail();
        $this->assertSame(hash('sha256', $token), $row['reset_token_hash']);
    }

    public function testCellPhoneIsAcceptedAsAnAliasOfPhone(): void
    {
        $this->api('POST', '/admin/users', $this->adminUser(), [
            'firstName' => 'Jean', 'lastName' => 'Dupont', 'email' => 'jean@test.com', 'cellPhone' => '06.12.34.56.78',
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('0612345678', $this->responseJson()['cellPhone']);
    }

    public function testValidationUsesTheRegistrationRules(): void
    {
        $admin = $this->adminUser();
        $cases = [
            [['lastName' => 'D', 'email' => 'a@test.com', 'phone' => '0612345678'], '"firstName" is required and must be a string.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com'], '"phone" is required and must be a string.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 42, 'phone' => '0612345678'], '"email" is required and must be a string.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'pas-un-email', 'phone' => '0612345678'], 'This value is not a valid email address.'],
            [['firstName' => '  ', 'lastName' => 'D', 'email' => 'a@test.com', 'phone' => '0612345678'], '"firstName" must not be blank.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com', 'phone' => '+44 7911 123456'], 'Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com', 'phone' => ''], 'Le numéro de téléphone est obligatoire.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com', 'phone' => '0612345678', 'cellPhone' => '0612345678'], 'Indiquez le téléphone dans "phone" seulement.'],
            [['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com', 'phone' => '0612345678', 'password' => 'x'], 'Champ(s) inconnu(s) : password. Champs acceptés : firstName, lastName, email, phone.'],
        ];

        foreach ($cases as [$body, $message]) {
            $this->api('POST', '/admin/users', $admin, $body);
            $this->assertResponseStatusCodeSame(400, $message);
            $this->assertSame(['message' => $message], $this->responseJson());
        }

        // Même message que l'inscription pour le téléphone invalide
        $this->api('POST', '/api/registration', body: ['firstName' => 'J', 'lastName' => 'D', 'email' => 'a@test.com', 'cellPhone' => '+44 7911 123456', 'password' => 'x']);
        $this->assertSame('Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).', $this->responseJson()['message']);

        $this->api('POST', '/admin/users', $admin, ['firstName' => 'J']);
        $this->api('POST', '/admin/users', $admin);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(1, (int) $this->db()->fetchOne('SELECT COUNT(*) FROM users'), 'seul l\'admin existe');
    }

    public function testNoRoleCanBeChosen(): void
    {
        $admin = $this->adminUser();

        foreach (['roles' => ['ROLE_ADMIN'], 'role' => 'ROLE_ADMIN', 'admin' => true, 'isAdmin' => true] as $field => $value) {
            $this->api('POST', '/admin/users', $admin, self::body() + [$field => $value]);
            $this->assertResponseStatusCodeSame(400, $field);
            $this->assertSame(
                sprintf('Champ(s) refusé(s) : %s. Un compte créé par le studio est toujours un compte client : le rôle ne peut pas être choisi.', $field),
                $this->responseJson()['message'],
            );
        }
        $this->assertSame(0, (int) $this->db()->fetchOne('SELECT COUNT(*) FROM users WHERE email = ?', ['client@test.com']));
        $this->assertEmailCount(0);

        $this->api('POST', '/admin/users', $admin, self::body());
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('["ROLE_CUSTOMER"]', $this->db()->fetchOne('SELECT roles FROM users WHERE email = ?', ['client@test.com']));
    }

    public function testAnEmailAlreadyUsedGivesTheExistingAccountId(): void
    {
        $admin = $this->adminUser();
        $existing = $this->createUser('pris@test.com');

        $this->api('POST', '/admin/users', $admin, self::body('PRIS@Test.COM'));

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(
            ['message' => 'Un compte existe déjà avec cette adresse e-mail.', 'existingUserId' => $existing->getId()?->toInt()],
            $this->responseJson(),
        );
        $this->assertEmailCount(0);

        // Un compte créé par le studio bloque aussi l'adresse
        $created = $this->createdCustomerId('invite@test.com');
        $this->api('POST', '/admin/users', $admin, self::body('Invite@test.com'));
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame($created, $this->responseJson()['existingUserId']);
    }

    public function testTheAddressOfADeletedAccountCanBeReused(): void
    {
        $admin = $this->adminUser();
        $deleted = $this->createUser('ancien@test.com');
        $this->api('DELETE', '/api/me', $deleted, ['password' => self::PASSWORD]);
        $this->assertResponseStatusCodeSame(204);

        $this->api('POST', '/admin/users', $admin, self::body('ancien@test.com'));

        $this->assertResponseStatusCodeSame(201);
        $this->assertNotSame($deleted->getId()?->toInt(), $this->responseJson()['id']);
    }

    public function testLoginIsImpossibleUntilThePasswordIsDefined(): void
    {
        $this->createUser('autre@test.com');
        $this->createdCustomerId();
        $token = $this->tokenFromLastEmail();

        // Même réponse qu'un mauvais mot de passe sur un compte actif : rien ne révèle le compte en attente
        $this->api('POST', '/api/login', body: ['email' => 'autre@test.com', 'password' => 'mauvais']);
        $this->assertResponseStatusCodeSame(401);
        $wrongPassword = $this->client->getResponse()->getContent();
        foreach (['', 'mauvais', '!deleted', '!invitation-pending'] as $attempt) {
            $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => $attempt]);
            $this->assertResponseStatusCodeSame(401);
            $this->assertSame($wrongPassword, $this->client->getResponse()->getContent());
            $this->assertSame(['message' => 'Identifiants invalides.'], $this->responseJson());
        }

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => true], $this->responseJson());
        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $this->responseJson()['user']['roles']);
    }

    public function testTheInvitationTokenIsSingleUse(): void
    {
        $this->createdCustomerId();
        $token = $this->tokenFromLastEmail();

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => 'Autre-Mot-De-Passe-2']);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['error' => 'Token invalide ou expiré'], $this->responseJson());
        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => false], $this->responseJson());

        $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();
    }

    public function testAnExpiredInvitationIsRefused(): void
    {
        $id = $this->createdCustomerId();
        $token = $this->tokenFromLastEmail();
        $this->db()->update('users', ['reset_token_expire_at' => (new \DateTimeImmutable('-1 minute'))->format('Y-m-d H:i:s')], ['id' => $id]);

        $this->api('GET', '/verify/'.$token);
        $this->assertSame(['valid' => false], $this->responseJson());
        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['error' => 'Token invalide ou expiré'], $this->responseJson());
        $this->assertNull($this->db()->fetchOne('SELECT password FROM users WHERE id = ?', [$id]));

        // La liste admin signale l'invitation expirée
        $this->api('GET', '/admin/users', $this->adminUser());
        $user = array_column($this->responseJson(), null, 'id')[$id];
        $this->assertTrue($user['invitationPending']);
        $this->assertTrue($user['invitationExpired']);
    }

    public function testResendIssuesANewTokenAndInvalidatesTheOldOne(): void
    {
        $admin = $this->adminUser();
        $id = $this->createdCustomerId();
        $oldToken = $this->tokenFromLastEmail();
        // Invitation expirée : le renvoi la remplace (le renvoi est aussi possible avant l'expiration, voir plus bas)
        $this->db()->update('users', ['reset_token_expire_at' => '2026-01-01 00:00:00'], ['id' => $id]);
        $checkpoint = self::emailCheckpoint();

        $this->api('POST', '/admin/users/'.$id.'/resend-invitation', $admin);

        $this->assertResponseIsSuccessful();
        $json = $this->responseJson();
        $this->assertSame('L\'invitation a été renvoyée. Le lien précédent n\'est plus valable.', $json['message']);
        $this->assertSame($id, $json['id']);
        $this->assertTrue($json['invitationPending']);
        $this->assertFalse($json['invitationExpired']);
        self::assertEmailCountSince($checkpoint, 1);
        $this->assertEmailHeaderSame(self::lastSentEmail(), 'Subject', 'Votre compte a été créé');
        $newToken = $this->tokenFromLastEmail();
        $this->assertNotSame($oldToken, $newToken);

        // Renvoi avant expiration : encore un nouveau lien, le précédent est invalidé
        $this->api('POST', '/admin/users/'.$id.'/resend-invitation', $admin);
        $this->assertResponseIsSuccessful();
        $latestToken = $this->tokenFromLastEmail();

        foreach ([$oldToken, $newToken] as $stale) {
            $this->api('POST', '/reset/password', body: ['token' => $stale, 'password' => self::NEW_PASSWORD]);
            $this->assertResponseStatusCodeSame(400);
        }
        $this->api('POST', '/reset/password', body: ['token' => $latestToken, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();

        // Mot de passe défini : plus d'invitation à renvoyer
        $checkpoint = self::emailCheckpoint();
        $this->api('POST', '/admin/users/'.$id.'/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(['message' => 'Le mot de passe de ce compte est déjà défini : aucune invitation n\'est en attente.'], $this->responseJson());
        self::assertEmailCountSince($checkpoint, 0);
    }

    public function testResendIsRefusedForAnAccountWithAPasswordOrUnknown(): void
    {
        $admin = $this->adminUser();
        $registered = $this->createUser('inscrit@test.com');

        $this->api('POST', '/admin/users/'.$registered->getId()?->toInt().'/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(409);

        $this->api('POST', '/admin/users/'.$admin->getId()?->toInt().'/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(409);

        $this->api('POST', '/admin/users/999999/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(404);

        $this->api('POST', '/admin/users/0/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(404);

        $this->api('DELETE', '/api/me', $registered, ['password' => self::PASSWORD]);
        $this->api('POST', '/admin/users/'.$registered->getId()?->toInt().'/resend-invitation', $admin);
        $this->assertResponseStatusCodeSame(404, 'compte supprimé');
        $this->assertEmailCount(0);
    }

    public function testAdminListShowsThePendingInvitationUntilThePasswordIsDefined(): void
    {
        $admin = $this->adminUser();
        $this->createUser('inscrit@test.com');
        $id = $this->createdCustomerId();
        $token = $this->tokenFromLastEmail();

        $this->api('GET', '/admin/users', $admin);
        $users = array_column($this->responseJson(), null, 'email');
        $this->assertSame(
            ['id', 'email', 'firstName', 'lastName', 'roles', 'cellPhone', 'createdAt', 'bookingsCount', 'cancelledBookingsCount',
                'origin', 'invitationPending', 'invitationExpiresAt', 'invitationExpired'],
            array_keys($users['client@test.com']),
        );
        $this->assertSame('admin', $users['client@test.com']['origin']);
        $this->assertTrue($users['client@test.com']['invitationPending']);
        $this->assertNotNull($users['client@test.com']['invitationExpiresAt']);
        $this->assertSame('website', $users['inscrit@test.com']['origin']);
        $this->assertFalse($users['inscrit@test.com']['invitationPending']);
        $this->assertNull($users['inscrit@test.com']['invitationExpiresAt']);
        $this->assertFalse($users['inscrit@test.com']['invitationExpired']);

        // GET /api/users garde sa forme
        $this->api('GET', '/api/users', $admin);
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/reset/password', body: ['token' => $token, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();

        $this->api('GET', '/admin/users', $admin);
        $user = array_column($this->responseJson(), null, 'id')[$id];
        $this->assertFalse($user['invitationPending']);
        $this->assertNull($user['invitationExpiresAt']);
        $this->assertSame('admin', $user['origin'], 'l\'origine reste celle de la création');
    }

    public function testForgottenPasswordOnAPendingAccountDefinesThePasswordWithoutLeakingAnything(): void
    {
        $this->createUser('inscrit@test.com');
        $this->createdCustomerId();
        $invitationToken = $this->tokenFromLastEmail();

        $this->api('POST', '/forgot/password', body: ['email' => 'inscrit@test.com']);
        $active = $this->client->getResponse()->getContent();
        $this->api('POST', '/forgot/password', body: ['email' => 'client@test.com']);
        $this->assertResponseIsSuccessful();
        $this->assertSame($active, $this->client->getResponse()->getContent(), 'même réponse qu\'un compte actif');
        $this->assertEmailHeaderSame(self::lastSentEmail(), 'Subject', 'Réinitialisation de votre mot de passe');
        $resetToken = $this->tokenFromLastEmail();

        // Le lien de mot de passe oublié remplace l'invitation
        $this->api('POST', '/reset/password', body: ['token' => $invitationToken, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseStatusCodeSame(400);
        $this->api('POST', '/reset/password', body: ['token' => $resetToken, 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();

        $this->api('POST', '/api/login', body: ['email' => 'client@test.com', 'password' => self::NEW_PASSWORD]);
        $this->assertResponseIsSuccessful();
    }

    public function testAdminCreatedCustomerCountsAsANewCustomerAndCanBeBookedFor(): void
    {
        $admin = $this->adminUser();
        $id = $this->createdCustomerId();

        // Saisie d'une réservation par le studio pour ce client (compte non supprimé)
        $this->api('POST', '/admin/bookings', $admin, [
            'customerId' => $id,
            'service' => 'recording',
            'startAt' => self::futureSlot('10:00', '+7 days'),
            'endAt' => self::futureSlot('11:00', '+7 days'),
        ]);
        $this->assertResponseStatusCodeSame(201);

        $this->api('GET', '/admin/stats', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertSame(1, $this->responseJson()['totals']['newCustomers']);
    }

    private function adminUser(): User
    {
        return $this->admin ??= $this->createAdmin();
    }

    private function createdCustomerId(string $email = 'client@test.com'): int
    {
        $this->api('POST', '/admin/users', $this->adminUser(), self::body($email));
        $this->assertResponseStatusCodeSame(201);

        return $this->responseJson()['id'];
    }

    /**
     * @return array<string, string>
     */
    private static function body(string $email = 'client@test.com'): array
    {
        return ['firstName' => 'Jean', 'lastName' => 'Dupont', 'email' => $email, 'phone' => '06 12 34 56 78'];
    }

    private function tokenFromLastEmail(): string
    {
        $message = self::lastSentEmail();
        $this->assertInstanceOf(Email::class, $message);
        if (1 !== preg_match('/token=([a-f0-9]{64})/', (string) $message->getHtmlBody(), $matches)) {
            $this->fail('Aucun jeton dans le dernier e-mail.');
        }

        return $matches[1];
    }

    private function db(): Connection
    {
        return $this->em->getConnection();
    }
}
