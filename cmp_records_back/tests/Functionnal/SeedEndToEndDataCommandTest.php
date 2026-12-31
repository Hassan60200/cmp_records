<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * app:e2e:seed : données des tests de bout en bout (Playwright) lues en JSON sur l'entrée standard.
 */
final class SeedEndToEndDataCommandTest extends ApiTestCase
{
    private const SPEC = [
        'password' => 'E2e-Password-123',
        'users' => [
            ['email' => 'admin@e2e.test', 'firstName' => 'Ada', 'lastName' => 'Admin', 'phone' => '0600000001', 'admin' => true],
            ['email' => 'client@e2e.test', 'firstName' => 'Chloé', 'lastName' => 'Client', 'phone' => '0600000002'],
        ],
        'services' => [
            ['slug' => 'e2e-paid', 'name' => 'Séance E2E payante', 'description' => 'Service avec tarif', 'hourlyPriceCents' => 4000, 'minDurationMinutes' => 60, 'color' => '#a78bfa'],
        ],
    ];

    public function testItCreatesAccountsWithTheGivenPasswordAndServices(): void
    {
        $tester = $this->runSeed(self::SPEC);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('2 compte(s) et 1 service(s) créé(s)', $tester->getDisplay());

        $admin = $this->user('admin@e2e.test');
        $customer = $this->user('client@e2e.test');
        $this->assertContains(User::ROLE_ADMIN, $admin->getRoles());
        $this->assertNotContains(User::ROLE_ADMIN, $customer->getRoles());
        $this->assertSame('Chloé', $customer->getFirstName());
        $hasher = self::fromContainer(PasswordHasherInterface::class);
        $this->assertTrue($hasher->verify((string) $customer->getPasswordHash(), 'E2e-Password-123'));

        $service = self::fromContainer(ServiceRepositoryInterface::class)->findBySlug('e2e-paid');
        $this->assertNotNull($service);
        $this->assertSame(4000, $service->getHourlyPrice()?->cents());
        $this->assertSame(60, $service->getMinimumDuration()->minutes());
        $this->assertSame('#A78BFA', $service->getColor()->toString());
        $this->assertTrue($service->isActive());
    }

    public function testItIsIdempotent(): void
    {
        $this->runSeed(self::SPEC);

        $tester = $this->runSeed(self::SPEC);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('0 compte(s) et 0 service(s) créé(s)', $tester->getDisplay());
    }

    public function testItSendsNoEmail(): void
    {
        $this->runSeed(self::SPEC);

        $this->assertEmailCount(0);
    }

    public function testItRefusesInvalidData(): void
    {
        $spec = self::SPEC;
        $spec['users'][1]['phone'] = 'pas un numéro';

        $tester = $this->runSeed($spec);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Données E2E invalides', $tester->getDisplay());
    }

    public function testItRefusesAnEmptyInput(): void
    {
        $tester = $this->runSeed(null);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('aucun JSON reçu', $tester->getDisplay());
    }

    /**
     * @param array<mixed>|null $spec
     */
    private function runSeed(?array $spec): CommandTester
    {
        $application = new Application(static::$kernel);
        $tester = new CommandTester($application->find('app:e2e:seed'));
        // Le JSON est passé comme une seule « réponse » : CommandTester l'expose en flux d'entrée
        $tester->setInputs(null === $spec ? [] : [json_encode($spec, \JSON_THROW_ON_ERROR)]);
        $tester->execute([], ['interactive' => false]);

        return $tester;
    }

    private function user(string $email): User
    {
        $user = self::fromContainer(UserRepositoryInterface::class)->findByEmail(Email::fromString($email));
        $this->assertNotNull($user);

        return $user;
    }
}
