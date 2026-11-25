<?php

namespace App\Tests\Functionnal;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Validation des données à l'inscription (POST /api/registration)
 * et en modification du profil (PATCH /api/user/{id}).
 */
final class UserValidationTest extends ApiTestCase
{
    private const VALID_REGISTRATION = [
        'email' => 'newuser@test.com',
        'password' => 'Studio-Test-123',
        'firstName' => 'New',
        'lastName' => 'User',
        'cellPhone' => '0611223344',
    ];

    // ---------- Inscription ----------

    public function testRegistrationNormalizesThePhoneNumber(): void
    {
        $this->register(['cellPhone' => '+33 6 12-34.56.78']);

        $this->assertResponseIsSuccessful();
        $this->assertSame('0612345678', $this->findUser('newuser@test.com')->getCellPhone());
    }

    public function testRegistrationHashesTheRawPassword(): void
    {
        $this->register();

        $this->assertResponseIsSuccessful();
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($this->findUser('newuser@test.com'), 'Studio-Test-123'));
    }

    public function testRegistrationWithInvalidPhoneReturns400(): void
    {
        $this->register(['cellPhone' => '06 12 34 56']);

        $this->assertValidationError('cellPhone');
        $this->assertNull($this->findUser('newuser@test.com'));
    }

    public function testRegistrationWithTooLongPhoneReturns400InsteadOfSqlError(): void
    {
        $this->register(['cellPhone' => '061234567890']);

        $this->assertValidationError('cellPhone');
    }

    public function testRegistrationWithInvalidEmailReturns400(): void
    {
        $this->register(['email' => 'pas-un-email']);

        $this->assertValidationError('email');
    }

    public function testRegistrationWithTooShortPasswordReturns400(): void
    {
        $this->register(['password' => 'court']);

        $this->assertValidationError('password');
        $this->assertStringContainsString('8 caractères', $this->responseJson()['errors']['password']);
    }

    public function testRegistrationWithMissingFieldReturns400(): void
    {
        $body = self::VALID_REGISTRATION;
        unset($body['lastName'], $body['password']);
        $this->api('POST', '/api/registration', body: $body);

        $this->assertValidationError('lastName');
        $this->assertArrayHasKey('password', $this->responseJson()['errors']);
    }

    public function testRegistrationWithBlankFieldReturns400(): void
    {
        $this->register(['firstName' => '   ']);

        $this->assertValidationError('firstName');
    }

    public function testRegistrationWithNonStringFieldReturns400(): void
    {
        $this->register(['cellPhone' => 612345678]);

        $this->assertValidationError('cellPhone');
    }

    public function testRegistrationWithAlreadyUsedEmailReturns400(): void
    {
        $this->createUser('newuser@test.com');

        $this->register();

        $this->assertValidationError('email');
        $this->assertSame('L\'adresse e-mail est déjà utilisée.', $this->responseJson()['message']);
    }

    // ---------- Modification du profil ----------

    public function testProfileEditNormalizesThePhoneNumber(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['cellPhone' => '+33 7 98.76-54 32']);

        $this->assertResponseIsSuccessful();
        $this->assertSame('0798765432', $this->findUser('client@test.com')->getCellPhone());
    }

    public function testProfileEditWithInvalidPhoneReturns400(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['cellPhone' => '1234567890']);

        $this->assertValidationError('cellPhone');
        $this->assertSame('0600000000', $this->findUser('client@test.com')->getCellPhone());
    }

    public function testProfileEditWithInvalidEmailReturns400(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['email' => 'pas-un-email']);

        $this->assertValidationError('email');
    }

    public function testProfileEditWithTooShortPasswordReturns400(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['password' => 'court']);

        $this->assertValidationError('password');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($this->findUser('client@test.com'), self::PASSWORD));
    }

    public function testProfileEditWithValidPasswordChangesIt(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['password' => 'Nouveau-Mdp-456']);

        $this->assertResponseIsSuccessful();
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($hasher->isPasswordValid($this->findUser('client@test.com'), 'Nouveau-Mdp-456'));
    }

    public function testProfileEditWithoutPasswordDoesNotRequireIt(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['firstName' => 'Nouveau']);

        $this->assertResponseIsSuccessful();
    }

    public function testProfileEditWithEmptyRequiredFieldReturns400(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('PATCH', '/api/user/'.$customer->getId(), $customer, ['lastName' => '']);

        $this->assertValidationError('lastName');
        $this->assertSame('User', $this->findUser('client@test.com')->getLastName());
    }

    // ---------- Helpers ----------

    private function register(array $override = []): void
    {
        $this->api('POST', '/api/registration', body: array_merge(self::VALID_REGISTRATION, $override));
    }

    private function findUser(string $email): ?User
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    /**
     * Réponse 400 au format {"message": "...", "errors": {"<champ>": "..."}}.
     */
    private function assertValidationError(string $field): void
    {
        $this->assertResponseStatusCodeSame(400);
        $data = $this->responseJson();
        $this->assertIsString($data['message'] ?? null);
        $this->assertArrayHasKey($field, $data['errors'] ?? []);
        $this->assertIsString($data['errors'][$field]);
    }
}
