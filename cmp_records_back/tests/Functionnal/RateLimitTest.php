<?php

namespace App\Tests\Functionnal;

/**
 * Limitation de débit (config/packages/rate_limiter.yaml) : 429 + Retry-After au-delà de la limite.
 */
final class RateLimitTest extends ApiTestCase
{
    public function testLoginIsBlockedAfterFiveFailures(): void
    {
        $this->createUser('rappeur@test.com');

        for ($i = 0; $i < 5; ++$i) {
            $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => 'mauvais']);
            $this->assertResponseStatusCodeSame(401);
        }

        // Même le bon mot de passe est refusé tant que la fenêtre n'est pas passée
        $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => self::PASSWORD]);

        $this->assertTooManyRequests();
    }

    public function testSuccessfulLoginResetsTheFailureCounter(): void
    {
        $this->createUser('rappeur@test.com');

        for ($round = 0; $round < 2; ++$round) {
            for ($i = 0; $i < 4; ++$i) {
                $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => 'mauvais']);
                $this->assertResponseStatusCodeSame(401);
            }
            $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => self::PASSWORD]);
            $this->assertResponseIsSuccessful();
        }
    }

    public function testLoginLimitIsPerEmail(): void
    {
        $this->createUser('rappeur@test.com');
        $this->createUser('autre@test.com');

        for ($i = 0; $i < 6; ++$i) {
            $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => 'mauvais']);
        }
        $this->assertResponseStatusCodeSame(429);

        $this->api('POST', '/api/login', body: ['email' => 'autre@test.com', 'password' => self::PASSWORD]);
        $this->assertResponseIsSuccessful();
    }

    public function testRegistrationIsLimitedPerIp(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->api('POST', '/api/registration', body: [
                'email' => "client{$i}@test.com",
                'password' => self::PASSWORD,
                'firstName' => 'New',
                'lastName' => 'User',
                'cellPhone' => '0611223344',
            ]);
            $this->assertResponseIsSuccessful();
        }

        $this->api('POST', '/api/registration', body: [
            'email' => 'client5@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);

        $this->assertTooManyRequests();
    }

    public function testForgotPasswordIsLimitedPerEmail(): void
    {
        $this->createUser('client@test.com');

        for ($i = 0; $i < 3; ++$i) {
            $this->api('POST', '/forgot/password', body: ['email' => 'client@test.com']);
            $this->assertResponseIsSuccessful();
        }

        // Casse différente : même e-mail normalisé
        $checkpoint = self::emailCheckpoint();
        $this->api('POST', '/forgot/password', body: ['email' => 'Client@Test.com']);
        $this->assertTooManyRequests();
        self::assertEmailCountSince($checkpoint, 0, 'aucun e-mail envoyé au-delà de la limite');
    }

    public function testBookingCreationIsLimitedPerUser(): void
    {
        $customer = $this->createUser('client@test.com');

        for ($i = 0; $i < 20; ++$i) {
            // Créneaux invalides (fin avant début) : 400, mais la tentative est comptée
            $this->api('POST', '/api/bookings', $customer, [
                'startAt' => self::futureSlot('12:00'),
                'endAt' => self::futureSlot('11:00'),
                'service' => 'recording',
            ]);
            $this->assertResponseStatusCodeSame(400);
        }

        $this->api('POST', '/api/bookings', $customer, [
            'startAt' => self::futureSlot('10:00'),
            'endAt' => self::futureSlot('11:00'),
            'service' => 'recording',
        ]);

        $this->assertTooManyRequests();
    }

    public function testContactFormIsLimitedPerIp(): void
    {
        $payload = ['name' => 'John Doe', 'email' => 'john@test.com', 'phone' => '', 'subject' => 'booking', 'message' => 'Bonjour'];

        for ($i = 0; $i < 5; ++$i) {
            $this->api('POST', '/api/contact', body: $payload);
            $this->assertResponseStatusCodeSame(201);
        }

        $checkpoint = self::emailCheckpoint();
        $this->api('POST', '/api/contact', body: $payload);

        $this->assertTooManyRequests();
        self::assertEmailCountSince($checkpoint, 0, 'aucune notification envoyée au-delà de la limite');
    }

        private function assertTooManyRequests(): void
    {
        $this->assertResponseStatusCodeSame(429);
        $this->assertMatchesRegularExpression('/^Trop de tentatives\. Veuillez réessayer dans \d+ minutes?\.$/', $this->responseJson()['message']);
        $retryAfter = $this->client->getResponse()->headers->get('Retry-After');
        $this->assertNotNull($retryAfter);
        $this->assertGreaterThan(0, (int) $retryAfter);
    }
}
