<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\ServiceSlug;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Tests\Support\Payment\FakePaymentGateway;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Infrastructure\Security\SecurityUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\RawMessage;

/**
 * Base des tests fonctionnels : schéma recréé à chaque test, avec les trois services historiques
 * (recording, mixing, production : sans tarif, 30 min minimum, couleurs de Version20261209100000, comme après les
 * migrations), helpers pour créer
 * des utilisateurs / services / réservations et appeler l'API avec ou sans JWT.
 *
 * Prérequis en local : base de test créée (php bin/console doctrine:database:create --env=test)
 * et clés JWT générées (php bin/console lexik:jwt:generate-keypair).
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const PASSWORD = 'Studio-Test-123';
    /** Couleurs des services historiques (migration Version20261209100000). */
    protected const RECORDING_COLOR = '#FB7185';
    protected const MIXING_COLOR = '#38BDF8';
    protected const PRODUCTION_COLOR = '#FBBF24';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::fromContainer(EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        // Mêmes services que ceux insérés par la migration Version20261208120000 (couleurs : Version20261209100000)
        $this->createService('recording', 'Enregistrement', displayOrder: 1, color: self::RECORDING_COLOR);
        $this->createService('mixing', 'Mixage & Mastering', displayOrder: 2, color: self::MIXING_COLOR);
        $this->createService('production', 'Production', displayOrder: 3, color: self::PRODUCTION_COLOR);

        // Compteurs de limitation de débit (config/packages/rate_limiter.yaml) remis à zéro : chaque test part de zéro
        $rateLimiterCache = static::getContainer()->get('cache.rate_limiter');
        \assert($rateLimiterCache instanceof CacheItemPoolInterface);
        $rateLimiterCache->clear();

        // Faux prestataire de paiement (état statique, voir la classe) : aucune session ni remboursement d'un test à l'autre
        FakePaymentGateway::reset();
    }

    /**
     * Service du conteneur de test, typé (le conteneur ne renvoie que object).
     *
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected static function fromContainer(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }

    /**
     * Paramètre du conteneur attendu en chaîne (app.frontend_url, app.contact_email…).
     */
    protected static function stringParameter(string $name): string
    {
        $value = static::getContainer()->getParameter($name);
        \assert(\is_string($value));

        return $value;
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(string $email, array $roles = ['ROLE_CUSTOMER']): User
    {
        $hasher = self::fromContainer(PasswordHasherInterface::class);

        $user = User::register(
            PersonName::create('Test', 'User'),
            Email::fromString($email),
            PhoneNumber::fromString('0600000000'),
            $hasher->hash(self::PASSWORD),
        );
        if (\in_array(User::ROLE_ADMIN, $roles, true)) {
            $user->promoteToAdmin();
        }

        self::fromContainer(UserRepositoryInterface::class)->save($user);

        return $user;
    }

    protected function createAdmin(string $email = 'admin@test.com'): User
    {
        return $this->createUser($email, ['ROLE_ADMIN']);
    }

    /**
     * $hourlyPriceCents null : service sans tarif ; $color null : couleur par défaut (HexColor::DEFAULT).
     */
    protected function createService(
        string $slug,
        string $name,
        ?int $hourlyPriceCents = null,
        int $minDurationMinutes = 30,
        int $displayOrder = 10,
        bool $active = true,
        ?string $color = null,
    ): Service {
        $service = Service::create(
            ServiceSlug::fromString($slug),
            $name,
            $name.' au studio',
            null === $hourlyPriceCents ? null : Money::fromCents($hourlyPriceCents),
            MinimumDuration::ofMinutes($minDurationMinutes),
            $displayOrder,
            $active,
            null === $color ? null : HexColor::fromString($color),
        );
        self::fromContainer(ServiceRepositoryInterface::class)->save($service);

        return $service;
    }

    protected function service(string $slug): Service
    {
        return self::fromContainer(ServiceRepositoryInterface::class)->findBySlug($slug)
            ?? throw new \LogicException(sprintf('Service "%s" absent.', $slug));
    }

    protected function createBooking(User $user, string $start, string $end, string $service = 'recording'): Booking
    {
        $booking = Booking::create(
            $user->getId(),
            TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
            $this->service($service),
        );

        self::fromContainer(BookingRepositoryInterface::class)->save($booking);

        return $booking;
    }

    protected function tokenFor(User $user): string
    {
        return self::fromContainer(JWTTokenManagerInterface::class)->create(SecurityUser::fromUser($user));
    }

    /**
     * Envoie une requête JSON. $as = null : sans authentification.
     *
     * @param array<mixed>|null $body
     */
    protected function api(string $method, string $uri, ?User $as = null, ?array $body = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $as) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$this->tokenFor($as);
        }

        $this->client->request($method, $uri, [], [], $server, null === $body ? null : json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * Repère dans les e-mails envoyés pendant le test. Depuis Symfony 8.2, les assertions Mailer voient les e-mails de
     * toutes les requêtes du client de test, et plus seulement ceux de la dernière : prendre un repère avant la requête
     * testée, puis lire ce qui a été envoyé depuis (emailsSentSince, assertEmailCountSince).
     */
    protected static function emailCheckpoint(): int
    {
        return \count(self::sentEmails());
    }

    /**
     * @return list<RawMessage>
     */
    protected static function emailsSentSince(int $checkpoint): array
    {
        return \array_slice(self::sentEmails(), $checkpoint);
    }

    protected static function assertEmailCountSince(int $checkpoint, int $count, string $message = ''): void
    {
        self::assertCount($count, self::emailsSentSince($checkpoint), $message);
    }

    protected static function lastSentEmail(): RawMessage
    {
        $emails = self::sentEmails();
        if ([] === $emails) {
            self::fail('Aucun e-mail envoyé pendant le test.');
        }

        return $emails[\count($emails) - 1];
    }

    /**
     * E-mails envoyés depuis le début du test, dans l'ordre (événements « envoyé » seulement, comme assertEmailCount).
     *
     * @return list<RawMessage>
     */
    private static function sentEmails(): array
    {
        $sent = array_filter(self::getMailerEvents(), static fn (MessageEvent $event): bool => !$event->isQueued());

        return array_values(array_map(static fn (MessageEvent $event): RawMessage => $event->getMessage(), $sent));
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
