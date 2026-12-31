<?php

namespace App\Shared\Infrastructure\Console;

use App\Booking\Application\Command\CreateService\CreateServiceCommand;
use App\Booking\Application\Command\CreateService\CreateServiceHandler;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\User\Application\Policy\PasswordPolicy;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Données des tests de bout en bout (Playwright, cmp_records_front/e2e) : comptes (clients, admins) avec un mot de
 * passe connu et services, décrits en JSON sur l'entrée standard :
 *
 *   {"password": "…",
 *    "users": [{"email": "…", "firstName": "…", "lastName": "…", "phone": "0600000000", "admin": false}],
 *    "services": [{"slug": "…", "name": "…", "description": "…", "hourlyPriceCents": 4000|null, "minDurationMinutes": 60, "color": "#RRGGBB"}]}
 *
 * Outil de test seulement : enregistrée en dev et en test (jamais en prod), et refusée sur toute base dont le nom ne
 * se termine pas par _e2e ou _test (jamais de compte au mot de passe connu dans la base de dev). Idempotente : un
 * compte ou un service déjà présent (même e-mail, même slug) est laissé tel quel. Les comptes sont créés directement
 * (aucun e-mail de bienvenue), les services par le cas d'usage de l'admin.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(
    name: 'app:e2e:seed',
    description: 'Crée les données des tests de bout en bout (JSON sur l\'entrée standard ; bases *_e2e et *_test seulement)',
)]
final class SeedEndToEndDataConsoleCommand extends Command
{
    private const ALLOWED_DATABASE = '/_(e2e|test)$/';

    public function __construct(
        private readonly Connection $connection,
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
        private readonly ServiceRepositoryInterface $services,
        private readonly CreateServiceHandler $createService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $database = (string) $this->connection->getDatabase();
        if (1 !== preg_match(self::ALLOWED_DATABASE, $database)) {
            $io->error(sprintf('Base « %s » refusée : app:e2e:seed ne s\'exécute que sur une base *_e2e ou *_test.', $database));

            return Command::FAILURE;
        }

        try {
            $spec = $this->readSpec($input);
            $password = self::string($spec, 'password');
            PasswordPolicy::assertAcceptable($password);
            $passwordHash = $this->hasher->hash($password);

            $createdUsers = 0;
            foreach (self::list($spec, 'users') as $entry) {
                $createdUsers += $this->createUser($entry, $passwordHash) ? 1 : 0;
            }
            $createdServices = 0;
            foreach (self::list($spec, 'services') as $entry) {
                $createdServices += $this->createService($entry) ? 1 : 0;
            }
        } catch (\InvalidArgumentException|\DomainException $e) {
            $io->error('Données E2E invalides : '.$e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Base %s : %d compte(s) et %d service(s) créé(s).', $database, $createdUsers, $createdServices));

        return Command::SUCCESS;
    }

    /**
     * @return array<mixed>
     */
    private function readSpec(InputInterface $input): array
    {
        $stream = ($input instanceof StreamableInputInterface ? $input->getStream() : null) ?? \STDIN;
        $json = stream_get_contents($stream);
        if (false === $json || '' === trim($json)) {
            throw new \InvalidArgumentException('aucun JSON reçu sur l\'entrée standard.');
        }

        $spec = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($spec)) {
            throw new \InvalidArgumentException('un objet JSON est attendu.');
        }

        return $spec;
    }

    /**
     * @param array<mixed> $entry
     */
    private function createUser(array $entry, string $passwordHash): bool
    {
        $email = Email::fromString(self::string($entry, 'email'));
        if (null !== $this->users->findByEmail($email)) {
            return false;
        }

        $user = User::register(
            PersonName::create(self::string($entry, 'firstName'), self::string($entry, 'lastName')),
            $email,
            PhoneNumber::fromString(self::string($entry, 'phone')),
            $passwordHash,
        );
        if (true === ($entry['admin'] ?? false)) {
            $user->promoteToAdmin();
        }
        $this->users->save($user);

        return true;
    }

    /**
     * @param array<mixed> $entry
     */
    private function createService(array $entry): bool
    {
        $slug = self::string($entry, 'slug');
        if (null !== $this->services->findBySlug($slug)) {
            return false;
        }

        $price = $entry['hourlyPriceCents'] ?? null;
        $minDuration = $entry['minDurationMinutes'] ?? MinimumDuration::STEP_MINUTES;
        $color = $entry['color'] ?? null;
        if ((null !== $price && !\is_int($price)) || !\is_int($minDuration) || (null !== $color && !\is_string($color))) {
            throw new \InvalidArgumentException(sprintf('service « %s » : hourlyPriceCents (entier ou null), minDurationMinutes (entier) ou color (chaîne) invalide.', $slug));
        }

        ($this->createService)(new CreateServiceCommand(
            $slug,
            self::string($entry, 'name'),
            \is_string($entry['description'] ?? null) ? $entry['description'] : '',
            $price,
            $minDuration,
            null,
            true,
            $color,
        ));

        return true;
    }

    /**
     * @param array<mixed> $data
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (!\is_string($value) || '' === $value) {
            throw new \InvalidArgumentException(sprintf('« %s » doit être une chaîne non vide.', $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<array<mixed>>
     */
    private static function list(array $data, string $key): array
    {
        $value = $data[$key] ?? [];
        if (!\is_array($value) || !array_is_list($value)) {
            throw new \InvalidArgumentException(sprintf('« %s » doit être une liste.', $key));
        }

        return array_map(static function (mixed $entry) use ($key): array {
            if (!\is_array($entry)) {
                throw new \InvalidArgumentException(sprintf('chaque élément de « %s » doit être un objet.', $key));
            }

            return $entry;
        }, $value);
    }
}
