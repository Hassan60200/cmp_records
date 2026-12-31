<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\Port\CustomerDirectoryInterface;
use App\Shared\Domain\ValueObject\UserId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

/**
 * Comptes clients lus dans la table `users` (contexte User), sans charger l'agrégat User.
 */
final class DbalCustomerDirectory implements CustomerDirectoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function isActiveCustomer(UserId $userId): bool
    {
        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM users WHERE id = :id AND deleted_at IS NULL',
            ['id' => $userId->toInt()],
            ['id' => Types::INTEGER],
        );
    }
}
