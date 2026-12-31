<?php

namespace App\Tests\Functionnal;

use App\User\Domain\Entity\User;
use App\User\Infrastructure\Security\SecurityUser;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\BrowserKit\Cookie as BrowserCookie;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * JWT transporté par le cookie HttpOnly BEARER : pose au login (jamais dans le corps), lecture par le firewall,
 * suppression au logout.
 *
 * Le cookie est Secure : le client de test (comme un navigateur) ne le renvoie que sur une URL https, d'où les
 * URL absolues https://localhost. Pas d'en-tête Authorization ici : seul le cookie authentifie.
 */
final class JwtCookieTest extends ApiTestCase
{
    private const FRONT = 'http://localhost:3000';

    public function testLoginSetsAnHttpOnlySecureLaxCookieAndDoesNotReturnTheToken(): void
    {
        $this->createUser('rappeur@test.com');

        $this->login('rappeur@test.com');

        $this->assertResponseIsSuccessful();
        $data = $this->responseJson();
        $this->assertArrayNotHasKey('token', $data);
        $this->assertSame('rappeur@test.com', $data['user']['email']);

        $cookie = $this->bearerCookie();
        $this->assertNotNull($cookie, 'Le login doit poser le cookie BEARER.');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertSame('/', $cookie->getPath());
        $this->assertNull($cookie->getDomain());

        // Le corps ne contient nulle part le JWT
        $jwt = (string) $cookie->getValue();
        $this->assertCount(3, explode('.', $jwt));
        $this->assertStringNotContainsString($jwt, (string) $this->client->getResponse()->getContent());

        // Même durée que le token
        $payload = json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true);
        $this->assertEqualsWithDelta($payload['exp'], $cookie->getExpiresTime(), 2);
        $this->assertEqualsWithDelta(time() + 3600, $cookie->getExpiresTime(), 5);
    }

    public function testFailedLoginSetsNoCookie(): void
    {
        $this->createUser('rappeur@test.com');

        $this->login('rappeur@test.com', 'mauvais');

        $this->assertResponseStatusCodeSame(401);
        $this->assertNull($this->bearerCookie());
    }

    public function testProtectedRouteAcceptsTheCookie(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $this->login('rappeur@test.com');

        $this->client->request('GET', 'https://localhost/api/bookings/user/'.$user->getId()->toInt(), server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->client->getRequest()->headers->has('Authorization'));
    }

    public function testCookieAuthenticatesStateChangingRequestFromTheFront(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $booking = $this->createBooking($user, '+10 days 10:00', '+10 days 12:00');
        $this->login('rappeur@test.com');

        $this->client->request('POST', 'https://localhost/api/bookings/'.$booking->getNumber().'/cancel', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ORIGIN' => self::FRONT,
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSame('cancelled', $this->responseJson()['status']);
    }

    public function testProtectedRouteRefusesAnExpiredCookie(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $this->setBearerCookie($this->expiredTokenFor($user));

        $this->client->request('GET', 'https://localhost/api/bookings/user/'.$user->getId()->toInt(), server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLogoutDeletesTheCookieWithTheSameAttributes(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $this->login('rappeur@test.com');

        $this->client->request('POST', 'https://localhost/api/logout', server: ['HTTP_ORIGIN' => self::FRONT]);

        $this->assertResponseStatusCodeSame(204);
        $cookie = $this->bearerCookie();
        $this->assertNotNull($cookie, 'Le logout doit renvoyer un Set-Cookie BEARER expiré.');
        $this->assertTrue($cookie->isCleared());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertSame('/', $cookie->getPath());
        $this->assertNull($cookie->getDomain());

        // Le client a oublié le cookie : la route protégée redevient inaccessible
        $this->assertNull($this->client->getCookieJar()->get('BEARER', '/', 'localhost'));
        $this->client->request('GET', 'https://localhost/api/bookings/user/'.$user->getId()->toInt(), server: ['HTTP_ACCEPT' => 'application/json']);
        $this->assertResponseStatusCodeSame(401);
    }

    public function testLogoutWorksWithAnExpiredToken(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $this->setBearerCookie($this->expiredTokenFor($user));

        $this->client->request('POST', 'https://localhost/api/logout', server: ['HTTP_ORIGIN' => self::FRONT]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertTrue($this->bearerCookie()?->isCleared());
    }

    public function testStaleCookieDoesNotBlockPublicRoutes(): void
    {
        $user = $this->createUser('rappeur@test.com');

        // Cookie expiré (horloge du poste en retard) puis cookie illisible (clés JWT régénérées)
        foreach ([$this->expiredTokenFor($user), 'aaa.bbb.ccc'] as $staleJwt) {
            $this->setBearerCookie($staleJwt);

            $this->client->request('GET', 'https://localhost/api/booking/services', server: ['HTTP_ACCEPT' => 'application/json']);
            $this->assertResponseIsSuccessful();

            // Reconnexion possible : le nouveau cookie remplace l'ancien
            $this->login('rappeur@test.com');
            $this->assertResponseIsSuccessful();
            $this->assertNotSame($staleJwt, $this->bearerCookie()?->getValue());
        }
    }

    public function testBusySlotsFlagTheCookieOwnersBookings(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');
        $this->createBooking($user, $day.' 10:00', $day.' 11:00');

        // Cookie valide (cas du navigateur) : "mine" = true
        $this->setBearerCookie($this->tokenFor($user));
        $this->client->request('GET', 'https://localhost/api/booking/slots', server: ['HTTP_ACCEPT' => 'application/json']);
        $this->assertResponseIsSuccessful();
        $this->assertSame([true], array_column(json_decode((string) $this->client->getResponse()->getContent(), true), 'mine'));

        // Cookie expiré ou illisible : la route publique répond comme pour un visiteur anonyme
        foreach ([$this->expiredTokenFor($user), 'aaa.bbb.ccc'] as $staleJwt) {
            $this->setBearerCookie($staleJwt);
            $this->client->request('GET', 'https://localhost/api/booking/slots', server: ['HTTP_ACCEPT' => 'application/json']);
            $this->assertResponseIsSuccessful();
            $this->assertSame([false], array_column(json_decode((string) $this->client->getResponse()->getContent(), true), 'mine'));
        }
    }

    public function testInvalidCookieIsRejectedOnProtectedRoutes(): void
    {
        $user = $this->createUser('rappeur@test.com');
        $this->setBearerCookie('aaa.bbb.ccc');

        $this->client->request('GET', 'https://localhost/api/bookings/user/'.$user->getId()->toInt(), server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseStatusCodeSame(401);
    }

    private function login(string $email, string $password = self::PASSWORD): void
    {
        $this->client->request('POST', 'https://localhost/api/login', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ORIGIN' => self::FRONT,
        ], content: json_encode(['email' => $email, 'password' => $password], JSON_THROW_ON_ERROR));
    }

    /**
     * Cookie BEARER de la dernière réponse (en-tête Set-Cookie), ou null.
     */
    private function bearerCookie(): ?Cookie
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ('BEARER' === $cookie->getName()) {
                return $cookie;
            }
        }

        return null;
    }

    private function setBearerCookie(string $jwt): void
    {
        $this->client->getCookieJar()->set(new BrowserCookie('BEARER', $jwt, null, '/', 'localhost', true, true, false, 'lax'));
    }

    private function expiredTokenFor(User $user): string
    {
        return self::fromContainer(JWTTokenManagerInterface::class)
            ->createFromPayload(SecurityUser::fromUser($user), ['exp' => time() - 60]);
    }
}
