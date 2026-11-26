<?php

namespace App\Tests\Functionnal;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Infrastructure\Persistence\Doctrine\MysqlBookingSlotLock;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

/**
 * Adaptateur de verrou (GET_LOCK MySQL + transaction), contre la vraie base de test.
 */
final class MysqlBookingSlotLockTest extends ApiTestCase
{
    private const LOCK_NAME = 'cmp_records.booking_slot';

    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = $this->em->getConnection();
    }

    public function testTheContainerUsesTheMysqlLock(): void
    {
        $this->assertInstanceOf(MysqlBookingSlotLock::class, static::getContainer()->get(BookingSlotLockInterface::class));
    }

    public function testOperationResultIsCommittedAndLockReleased(): void
    {
        $customer = $this->createUser('client@test.com');
        $lock = new MysqlBookingSlotLock($this->connection);

        $result = $lock->synchronized(function () use ($customer): string {
            $this->assertSame(0, (int) $this->otherConnection()->fetchOne('SELECT IS_FREE_LOCK(?)', [self::LOCK_NAME]), 'verrou tenu pendant l\'opération');
            $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');

            return 'ok';
        });

        $this->assertSame('ok', $result);
        $this->assertSame(1, $this->bookingCount());
        $this->assertLockIsFree();
    }

    public function testFailingOperationIsRolledBackAndLockReleased(): void
    {
        $customer = $this->createUser('client@test.com');
        $lock = new MysqlBookingSlotLock($this->connection);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('échec métier');

        try {
            $lock->synchronized(function () use ($customer): void {
                $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00');
                throw new \DomainException('échec métier');
            });
        } finally {
            $this->assertSame(0, $this->bookingCount(), 'insertion annulée');
            $this->assertLockIsFree();
        }
    }

    public function testLockHeldByAnotherRequestIsReportedAsUnavailable(): void
    {
        $other = $this->otherConnection();
        $this->assertSame(1, (int) $other->fetchOne('SELECT GET_LOCK(?, 0)', [self::LOCK_NAME]));

        $this->expectException(BookingSlotLockUnavailableException::class);

        try {
            (new MysqlBookingSlotLock($this->connection, timeoutSeconds: 0))->synchronized(function (): void {
                $this->fail('l\'opération ne s\'exécute pas sans le verrou');
            });
        } finally {
            $other->executeQuery('SELECT RELEASE_LOCK(?)', [self::LOCK_NAME]);
            $other->close();
        }
    }

    public function testBusyLockGives503OnBookingCreation(): void
    {
        $customer = $this->createUser('client@test.com');
        $other = $this->otherConnection();
        $other->fetchOne('SELECT GET_LOCK(?, 0)', [self::LOCK_NAME]);

        // Délai court pour le test : le verrou est tenu par « une autre requête »
        static::getContainer()->set(BookingSlotLockInterface::class, new MysqlBookingSlotLock($this->connection, timeoutSeconds: 0));
        $this->client->disableReboot();

        try {
            $this->api('POST', '/api/bookings', $customer, [
                'startAt' => self::futureSlot('10:00'),
                'endAt' => self::futureSlot('11:00'),
                'service' => 'recording',
            ]);
        } finally {
            $other->executeQuery('SELECT RELEASE_LOCK(?)', [self::LOCK_NAME]);
            $other->close();
        }

        $this->assertResponseStatusCodeSame(503);
        $this->assertSame('2', $this->client->getResponse()->headers->get('Retry-After'));
        $this->assertSame(0, $this->bookingCount());
    }

    private function otherConnection(): Connection
    {
        return DriverManager::getConnection($this->connection->getParams());
    }

    private function bookingCount(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM booking');
    }

    private function assertLockIsFree(): void
    {
        $this->assertSame(1, (int) $this->otherConnection()->fetchOne('SELECT IS_FREE_LOCK(?)', [self::LOCK_NAME]));
    }
}
