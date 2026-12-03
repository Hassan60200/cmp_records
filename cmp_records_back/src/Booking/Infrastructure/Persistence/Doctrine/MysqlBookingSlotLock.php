<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingSlotLockInterface;
use Doctrine\DBAL\Connection;

/**
 * Verrou applicatif MySQL (GET_LOCK) autour de « créneau libre ? puis insertion ».
 *
 * Pourquoi GET_LOCK et pas PESSIMISTIC_WRITE (SELECT … FOR UPDATE) : quand le créneau est libre, la requête de
 * chevauchement ne renvoie aucune ligne, donc il n'y a rien à verrouiller ; la protection reposerait sur les
 * verrous de plage (gap locks) d'InnoDB, qui dépendent des index et du niveau d'isolation et provoquent des
 * deadlocks entre deux requêtes concurrentes. Un verrou nommé unique sérialise simplement les créations
 * (un seul studio : toute réservation peut chevaucher toute autre), pour un coût négligeable à ce volume.
 *
 * Le verrou est pris AVANT d'ouvrir la transaction : sous REPEATABLE READ, l'instantané de lecture est créé à la
 * première lecture de la transaction, il voit donc la réservation validée par la requête précédente.
 * GET_LOCK est lié à la connexion : il est relâché dans tous les cas (finally), et par MySQL si la connexion tombe.
 */
final class MysqlBookingSlotLock implements BookingSlotLockInterface
{
    private const LOCK_NAME = 'cmp_records.booking_slot';

    public function __construct(
        private readonly Connection $connection,
        private readonly int $timeoutSeconds = 5,
    ) {}

    public function synchronized(callable $operation): mixed
    {
        $acquired = $this->connection->fetchOne('SELECT GET_LOCK(?, ?)', [self::LOCK_NAME, $this->timeoutSeconds]);
        if (1 !== (int) $acquired) {
            throw new BookingSlotLockUnavailableException();
        }

        try {
            // Transaction gérée sur la connexion (et non wrapInTransaction de l'EntityManager, qui le fermerait
            // sur une exception métier comme SlotAlreadyTakenException)
            $this->connection->beginTransaction();
            try {
                $result = $operation();
                $this->connection->commit();
            } catch (\Throwable $e) {
                $this->connection->rollBack();
                throw $e;
            }

            return $result;
        } finally {
            $this->connection->executeQuery('SELECT RELEASE_LOCK(?)', [self::LOCK_NAME]);
        }
    }
}
