<?php

namespace App\User\Infrastructure\Persistence\Doctrine;

use App\User\Application\ReadModel\AdminUserList\AdminUserListReadModelInterface;
use App\User\Application\ReadModel\AdminUserList\AdminUserView;
use Doctrine\DBAL\Connection;

/**
 * Liste admin des utilisateurs en une seule requête SQL : `users` joint (LEFT JOIN) aux compteurs de `booking`
 * groupés par `user_id` (lecture seule, pas de N+1, aucun agrégat chargé, comme DbalPersonalDataReadModel).
 *
 * Comme DbalPersonalDataReadModel, la table `booking` est lue en SQL brut (statut comparé à sa valeur stockée,
 * sans dépendre des classes du contexte Booking).
 *
 * - `bookingsCount` : réservations non annulées (statut `confirmed` ou `pending`), c'est-à-dire celles qui occupent
 *   leur créneau (BookingStatus::holdsSlot), passées et à venir confondues ; `cancelledBookingsCount` : statut `cancelled`.
 *   Aucune réservation : 0 et 0.
 * - `origin`, `invitationPending`, `invitationExpiresAt` : compte créé par le studio et invitation en attente
 *   (voir sql()).
 * - `users.created_at` est écrit par PHP sans fuseau, donc dans le fuseau PHP par défaut (`date.timezone`,
 *   Europe/Paris sous Docker) : relu tel quel (heure murale de Paris dans ce cas).
 */
final class DbalAdminUserListReadModel implements AdminUserListReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function listActiveUsers(): array
    {
        return array_map(self::view(...), $this->connection->fetchAllAssociative(
            $this->sql(''),
            ['cancelled' => 'cancelled'],
        ));
    }

    public function findActiveUser(int $id): ?AdminUserView
    {
        $row = $this->connection->fetchAssociative(
            $this->sql('AND u.id = :id'),
            ['cancelled' => 'cancelled', 'id' => $id],
        );

        return false === $row ? null : self::view($row);
    }

    /**
     * Invitation en attente : `password` NULL (compte créé par le studio, mot de passe pas encore défini) ;
     * échéance = celle du lien en cours (`reset_token_expire_at` : invitation, ou lien de mot de passe oublié qui l'a
     * remplacée), null si aucun lien n'est en cours.
     */
    private function sql(string $extraCondition): string
    {
        return <<<SQL
            SELECT u.id, u.email, u.first_name, u.last_name, u.cell_phone, u.roles, u.created_at, u.origin,
                   (u.password IS NULL) AS invitation_pending,
                   CASE WHEN u.password IS NULL THEN u.reset_token_expire_at END AS invitation_expires_at,
                   COALESCE(b.active_count, 0) AS bookings_count,
                   COALESCE(b.cancelled_count, 0) AS cancelled_bookings_count
            FROM users u
            LEFT JOIN (
                SELECT user_id,
                       SUM(CASE WHEN status <> :cancelled THEN 1 ELSE 0 END) AS active_count,
                       SUM(CASE WHEN status = :cancelled THEN 1 ELSE 0 END) AS cancelled_count
                FROM booking
                GROUP BY user_id
            ) b ON b.user_id = u.id
            WHERE u.deleted_at IS NULL {$extraCondition}
            ORDER BY u.id
            SQL;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function view(array $row): AdminUserView
    {
        $roles = json_decode((string) $row['roles'], true);
        $roles = \is_array($roles) ? array_map('strval', $roles) : [];

        return new AdminUserView(
            id: (int) $row['id'],
            email: (string) $row['email'],
            firstName: (string) $row['first_name'],
            lastName: (string) $row['last_name'],
            cellPhone: (string) $row['cell_phone'],
            // Mêmes rôles que User::getRoles (ROLE_USER toujours ajouté)
            roles: array_values(array_unique([...$roles, 'ROLE_USER'])),
            createdAt: null === $row['created_at'] ? null : new \DateTimeImmutable((string) $row['created_at']),
            bookingsCount: (int) $row['bookings_count'],
            cancelledBookingsCount: (int) $row['cancelled_bookings_count'],
            origin: (string) $row['origin'],
            invitationPending: (bool) $row['invitation_pending'],
            invitationExpiresAt: null === $row['invitation_expires_at'] ? null : new \DateTimeImmutable((string) $row['invitation_expires_at']),
        );
    }
}
