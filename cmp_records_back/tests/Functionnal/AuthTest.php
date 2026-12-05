<?php

namespace App\Tests\Functionnal;

final class AuthTest extends ApiTestCase
{
    public function testUserCanLogInWithCorrectCredentials(): void
    {
        $this->createUser('rappeur@test.com');

        $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => self::PASSWORD]);

        $this->assertResponseIsSuccessful();
        $data = $this->responseJson();
        // Le JWT est dans le cookie HttpOnly BEARER, plus dans le corps (voir JwtCookieTest)
        $this->assertArrayNotHasKey('token', $data);
        $this->assertSame('rappeur@test.com', $data['user']['email']);
    }

    public function testLoginWithBadPasswordReturns401(): void
    {
        $this->createUser('rappeur@test.com');

        $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => 'mauvais']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLoginWithUnknownEmailGivesSameAnswerAsBadPassword(): void
    {
        $this->createUser('rappeur@test.com');

        $this->api('POST', '/api/login', body: ['email' => 'rappeur@test.com', 'password' => 'mauvais']);
        $badPassword = $this->client->getResponse()->getContent();

        $this->api('POST', '/api/login', body: ['email' => 'inconnu@test.com', 'password' => 'mauvais']);

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame($badPassword, $this->client->getResponse()->getContent());
    }

    public function testUserCanRegister(): void
    {
        $this->api('POST', '/api/registration', body: [
            'email' => 'newuser@test.com',
            'password' => self::PASSWORD,
            'firstName' => 'New',
            'lastName' => 'User',
            'cellPhone' => '0611223344',
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testApiRequiresAToken(): void
    {
        $this->api('GET', '/api/bookings/user/1');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testServicesArePublic(): void
    {
        $this->api('GET', '/api/booking/services');

        $this->assertResponseIsSuccessful();
        $this->assertCount(3, $this->responseJson());
    }
}
