<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Entity\User;
use App\Shared\Domain\ValueObject\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base des tests fonctionnels : schéma recréé à chaque test, helpers pour créer
 * des utilisateurs / réservations et appeler l'API avec ou sans JWT.
 *
 * Prérequis en local : base de test créée (php bin/console doctrine:database:create --env=test)
 * et clés JWT générées (php bin/console lexik:jwt:generate-keypair).
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const PASSWORD = 'Studio-Test-123';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function createUser(string $email, array $roles = ['ROLE_CUSTOMER']): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Test')
            ->setLastName('User')
            ->setCellPhone('0600000000')
            ->setRoles($roles);
        $user->setPassword($hasher->hashPassword($user, self::PASSWORD));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createAdmin(string $email = 'admin@test.com'): User
    {
        return $this->createUser($email, ['ROLE_ADMIN']);
    }

    protected function createBooking(User $user, string $start, string $end): Booking
    {
        $booking = Booking::create(
            UserId::fromInt($user->getId()),
            TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
            ServiceType::RECORDING,
        );

        static::getContainer()->get(BookingRepositoryInterface::class)->save($booking);

        return $booking;
    }

    protected function tokenFor(User $user): string
    {
        return static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);
    }

    /**
     * Envoie une requête JSON. $as = null : sans authentification.
     */
    protected function api(string $method, string $uri, ?User $as = null, ?array $body = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $as) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$this->tokenFor($as);
        }

        $this->client->request($method, $uri, [], [], $server, null === $body ? null : json_encode($body));
    }

    protected function responseJson(): mixed
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    /**
     * Date future au format attendu par l'API ("YYYY-MM-DDTHH:mm:00").
     */
    protected static function futureSlot(string $time, string $day = '+7 days'): string
    {
        return (new \DateTimeImmutable($day))->format('Y-m-d').'T'.$time.':00';
    }
}
