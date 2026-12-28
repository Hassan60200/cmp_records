<?php

namespace App\Tests\Functionnal;

use Symfony\Component\BrowserKit\Cookie as BrowserCookie;

/**
 * Protection CSRF par l'en-tête Origin (OriginCheckSubscriber) et CORS avec credentials (nelmio).
 * Origine autorisée en test : CORS_ALLOW_ORIGIN = http://localhost:3000 (.env).
 */
final class OriginCheckTest extends ApiTestCase
{
    private const FRONT = 'http://localhost:3000';
    private const EVIL = 'https://evil.example';

    public function testStateChangingRequestFromAForeignOriginIsRefusedWithACookie(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $booking = $this->createBooking($user, '+10 days 10:00', '+10 days 12:00');
        $this->setBearerCookie($this->tokenFor($user));

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ORIGIN' => self::EVIL,
        ]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(['message' => 'Origine de la requête non autorisée.'], $this->responseJson());
        $this->assertFalse($this->client->getResponse()->headers->has('Access-Control-Allow-Origin'));

        // La réservation n'a pas été annulée
        $this->api('GET', '/api/bookings/'.$booking->getNumber(), $user);
        $this->assertSame('confirmed', $this->responseJson()['status']);
    }

    public function testPublicLoginFromAForeignOriginIsRefused(): void
    {
        $this->createUser('rappeur@test.com');

        $this->client->request('POST', '/api/login', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => self::EVIL,
        ], content: json_encode(['email' => 'rappeur@test.com', 'password' => self::PASSWORD], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testOpaqueNullOriginIsRefused(): void
    {
        $this->client->request('POST', '/api/contact', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => 'null',
        ], content: json_encode(['name' => 'Test', 'email' => 'a@test.com', 'subject' => 'Sujet', 'message' => 'Bonjour le studio'], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCookieWithoutOriginNorRefererIsRefused(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $booking = $this->createBooking($user, '+10 days 10:00', '+10 days 12:00');
        $this->setBearerCookie($this->tokenFor($user));

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCookieWithoutOriginFallsBackToTheReferer(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $booking = $this->createBooking($user, '+10 days 10:00', '+10 days 12:00');
        $this->setBearerCookie($this->tokenFor($user));

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_REFERER' => self::EVIL.'/piege',
        ]);
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_REFERER' => self::FRONT.'/profile',
        ]);
        $this->assertResponseIsSuccessful();
    }

    public function testAuthorizationHeaderWithoutOriginIsAccepted(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $booking = $this->createBooking($user, '+10 days 10:00', '+10 days 12:00');
        // Un cookie traîne dans le client, mais l'en-tête Authorization (qu'une page tierce ne peut pas poser) prime
        $this->setBearerCookie($this->tokenFor($user));

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($user),
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testRefusedRequestDoesNotConsumeTheLoginRateLimit(): void
    {
        $this->createUser('rappeur@test.com');

        for ($i = 0; $i < 6; ++$i) {
            $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => self::EVIL],
                content: json_encode(['email' => 'rappeur@test.com', 'password' => 'mauvais'], JSON_THROW_ON_ERROR));
            $this->assertResponseStatusCodeSame(403);
        }

        $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => self::PASSWORD]);
        $this->assertResponseIsSuccessful();
    }

    public function testApiOwnOriginIsAccepted(): void
    {
        $this->createUser('rappeur@test.com');

        // Même origine que l'API (ex. documentation API Platform servie par le back)
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => 'http://localhost'],
            content: json_encode(['email' => 'rappeur@test.com', 'password' => self::PASSWORD], JSON_THROW_ON_ERROR));

        $this->assertResponseIsSuccessful();
    }

    public function testCorsPreflightAllowsCredentialsForTheExactFrontOrigin(): void
    {
        $this->client->request('OPTIONS', '/api/login', server: [
            'HTTP_ORIGIN' => self::FRONT,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ]);

        $headers = $this->client->getResponse()->headers;
        $this->assertResponseIsSuccessful();
        $this->assertSame(self::FRONT, $headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('true', $headers->get('Access-Control-Allow-Credentials'));
    }

    public function testCorsPreflightIgnoresAForeignOrigin(): void
    {
        $this->client->request('OPTIONS', '/api/login', server: [
            'HTTP_ORIGIN' => self::EVIL,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);

        $this->assertNotSame(self::EVIL, $this->client->getResponse()->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $this->client->getResponse()->headers->get('Access-Control-Allow-Origin'));
    }

    private function setBearerCookie(string $jwt): void
    {
        $this->client->getCookieJar()->set(new BrowserCookie('BEARER', $jwt, null, '/', 'localhost', true, true, false, 'lax'));
    }
}
