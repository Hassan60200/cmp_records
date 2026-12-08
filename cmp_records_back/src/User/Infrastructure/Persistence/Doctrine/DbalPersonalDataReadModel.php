<?php

namespace App\User\Infrastructure\Persistence\Doctrine;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\ReadModel\PersonalData\ExportedBooking;
use App\User\Application\ReadModel\PersonalData\ExportedContactMessage;
use App\User\Application\ReadModel\PersonalData\ExportedProfile;
use App\User\Application\ReadModel\PersonalData\PersonalDataExport;
use App\User\Application\ReadModel\PersonalData\PersonalDataReadModelInterface;
use Doctrine\DBAL\Connection;

/**
 * Export des données d'un client par requêtes SQL sur `users`, `booking` et `contact_message`
 * (lecture seule, aucun agrégat chargé, comme DbalDashboardStatsReadModel).
 *
 * Messages de contact : rattachés par l'adresse e-mail seule (pas de clé étrangère), comparée sans tenir compte
 * de la casse (LOWER des deux côtés) : une adresse e-mail est en pratique insensible à la casse, les deux
 * contextes l'enregistrent en minuscules, et une ancienne saisie en majuscules reste rattachée à son auteur.
 */
final class DbalPersonalDataReadModel implements PersonalDataReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function export(UserId $userId): ?PersonalDataExport
    {
        $user = $this->connection->fetchAssociative(
            'SELECT id, first_name, last_name, email, cell_phone, roles, created_at FROM users WHERE id = :id AND deleted_at IS NULL',
            ['id' => $userId->toInt()],
        );
        if (false === $user) {
            return null;
        }

        $roles = json_decode((string) $user['roles'], true);
        $profile = new ExportedProfile(
            id: (int) $user['id'],
            firstName: (string) $user['first_name'],
            lastName: (string) $user['last_name'],
            email: (string) $user['email'],
            cellPhone: (string) $user['cell_phone'],
            roles: \is_array($roles) ? array_values(array_map('strval', $roles)) : [],
            createdAt: self::date($user['created_at']),
        );

        $bookings = array_map(
            static fn (array $row): ExportedBooking => new ExportedBooking(
                number: (int) $row['id'],
                service: (string) $row['service_slug'],
                serviceLabel: (string) $row['service_name'],
                priceCents: null === $row['price_cents'] ? null : (int) $row['price_cents'],
                startAt: self::requiredDate($row['start_at']),
                endAt: self::requiredDate($row['end_at']),
                totalTime: (string) $row['total_time'],
                status: (string) $row['status'],
                createdAt: self::requiredDate($row['created_at']),
                updatedAt: self::date($row['updated_at']),
                cancelledAt: self::date($row['cancelled_at']),
                reminderSentAt: self::date($row['reminder_sent_at']),
            ),
            $this->connection->fetchAllAssociative(
                <<<'SQL'
                    SELECT b.id, s.slug AS service_slug, s.name AS service_name, b.price_cents, b.start_at, b.end_at, b.total_time,
                           b.status, b.created_at, b.updated_at, b.cancelled_at, b.reminder_sent_at
                    FROM booking b
                    INNER JOIN service s ON s.id = b.service_id
                    WHERE b.user_id = :id
                    ORDER BY b.start_at, b.id
                    SQL,
                ['id' => $userId->toInt()],
            ),
        );

        $messages = array_map(
            static fn (array $row): ExportedContactMessage => new ExportedContactMessage(
                name: (string) $row['name'],
                email: (string) $row['email'],
                phone: null === $row['phone'] ? null : (string) $row['phone'],
                subject: (string) $row['subject'],
                message: (string) $row['message'],
                sentAt: self::requiredDate($row['created_at']),
            ),
            $this->connection->fetchAllAssociative(
                'SELECT name, email, phone, subject, message, created_at FROM contact_message WHERE LOWER(email) = LOWER(:email) ORDER BY created_at, id',
                ['email' => (string) $user['email']],
            ),
        );

        return new PersonalDataExport($profile, $bookings, $messages);
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        return null === $value ? null : self::requiredDate($value);
    }

    private static function requiredDate(mixed $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable((string) $value);
    }
}
