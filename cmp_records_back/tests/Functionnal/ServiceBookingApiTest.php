<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;

/**
 * Services gérés en base côté client : catalogue public, service désactivé ou durée trop courte refusés (400),
 * prix figé à la réservation, anciens ids numériques 1/2/3 encore acceptés.
 */
final class ServiceBookingApiTest extends ApiTestCase
{
    public function testPublicCatalogListsActiveServicesWithPriceAndMinimumDuration(): void
    {
        $this->createService('home-studio', 'Home studio', hourlyPriceCents: 3550, minDurationMinutes: 90, displayOrder: 0);
        $this->createService('karaoke', 'Karaoké', hourlyPriceCents: 1000, displayOrder: 4, active: false);

        $this->api('GET', '/api/booking/services');

        $this->assertResponseIsSuccessful();
        $services = $this->responseJson();
        // Ordre d'affichage ; service inactif absent
        $this->assertSame(['home-studio', 'recording', 'mixing', 'production'], array_column($services, 'id'));
        $this->assertSame([
            'id' => 'home-studio',
            'slug' => 'home-studio',
            'name' => 'Home studio',
            'icon' => 'Music',
            'description' => 'Home studio au studio',
            'hourlyPriceCents' => 3550,
            'currency' => 'EUR',
            'priced' => true,
            'minDurationMinutes' => 90,
            'displayOrder' => 0,
            // Créé sans couleur : couleur par défaut
            'color' => '#94A3B8',
            // Réglages de l'acompte en ligne (BOOKING_DEPOSIT_PERCENT, minimum encaissable), identiques pour tous
            'depositPercent' => 30,
            'minDepositCents' => 50,
        ], $services[0]);
        $this->assertSame([30, 30, 30], array_column(\array_slice($services, 1), 'depositPercent'));
        $this->assertSame([50, 50, 50], array_column(\array_slice($services, 1), 'minDepositCents'));
        // Services historiques : sans tarif (null, pas 0), icônes de l'ancien catalogue
        $this->assertSame([null, null, null], array_column(\array_slice($services, 1), 'hourlyPriceCents'));
        $this->assertSame([false, false, false], array_column(\array_slice($services, 1), 'priced'));
        $this->assertSame(['Mic', 'Headphones', 'Music'], array_column(\array_slice($services, 1), 'icon'));
        // Couleurs des services historiques (migration Version20261209100000)
        $this->assertSame([self::RECORDING_COLOR, self::MIXING_COLOR, self::PRODUCTION_COLOR], array_column(\array_slice($services, 1), 'color'));
    }

    public function testCatalogReturnsTheColorChangedByTheAdmin(): void
    {
        $mixing = $this->service('mixing');
        $mixing->recolor(HexColor::fromString('#22c55e'));
        static::getContainer()->get(ServiceRepositoryInterface::class)->save($mixing);

        $this->api('GET', '/api/booking/services');

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            ['recording' => self::RECORDING_COLOR, 'mixing' => '#22C55E', 'production' => self::PRODUCTION_COLOR],
            array_column($this->responseJson(), 'color', 'id'),
        );
    }

    public function testCatalogIsPublic(): void
    {
        $this->api('GET', '/api/booking/services');

        $this->assertResponseIsSuccessful();
        $this->assertCount(3, $this->responseJson());
    }

    public function testBookingAcceptsSlugAndLegacyNumericId(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->book($customer, 'mixing', '10:00', '11:00');
        $this->assertResponseStatusCodeSame(201);
        $this->book($customer, '3', '12:00', '13:00');
        $this->assertResponseStatusCodeSame(201);

        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertSame(['mixing', 'production'], array_column(array_column($this->responseJson(), 'service'), 'slug'));
    }

    public function testInactiveServiceIsRefused(): void
    {
        $customer = $this->createUser('client@test.com');
        $service = $this->service('production');
        $service->deactivate();
        static::getContainer()->get(ServiceRepositoryInterface::class)->save($service);

        $this->book($customer, 'production', '10:00', '11:00');

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le service « Production » n\'est plus proposé à la réservation.'], $this->responseJson());
        $this->assertSame(0, $this->bookingCount());
    }

    public function testSessionShorterThanTheMinimumIsRefused(): void
    {
        $customer = $this->createUser('client@test.com');
        $this->createService('album', 'Album complet', hourlyPriceCents: 5000, minDurationMinutes: 120);

        $this->book($customer, 'album', '10:00', '11:30');
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'La durée minimale d\'une séance « Album complet » est de 2 h (séance demandée : 1 h 30).'], $this->responseJson());

        $this->book($customer, 'album', '10:00', '12:00');
        $this->assertResponseStatusCodeSame(201);
    }

    public function testUnknownServiceIsRefused(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->book($customer, 'karaoke', '10:00', '11:00');
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Service inconnu : "karaoke".'], $this->responseJson());

        $this->book($customer, '4', '10:00', '11:00');
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Service inconnu : "4".'], $this->responseJson());
    }

    public function testPriceIsFrozenAtBookingTime(): void
    {
        $customer = $this->createUser('client@test.com');
        $admin = $this->createAdmin();
        $service = $this->createService('voix', 'Voix off', hourlyPriceCents: 3333);

        // 90 min à 33,33 €/h = 4 999,5 centimes → 50,00 € (demi vers le haut)
        $this->book($customer, 'voix', '10:00', '11:30');
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(5000, $this->responseJson()['priceCents']);
        $number = $this->responseJson()['id'];

        // Le tarif change ensuite : la réservation garde son prix
        $service->changeHourlyPrice(Money::fromCents(9000));
        static::getContainer()->get(ServiceRepositoryInterface::class)->save($service);

        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertSame(5000, $this->responseJson()[0]['priceCents']);
        $this->api('GET', '/api/bookings/'.$number, $admin);
        $this->assertSame(5000, $this->responseJson()['priceCents']);
        $this->assertSame('Voix off', $this->responseJson()['serviceName']);
    }

    public function testServiceWithoutPriceIsBookableWithANullPrice(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->book($customer, 'recording', '10:00', '11:00');

        $this->assertResponseStatusCodeSame(201);
        $this->assertNull($this->responseJson()['priceCents']);
        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertNull($this->responseJson()[0]['priceCents']);
        $this->assertSame(['id' => 'recording', 'name' => 'RECORDING', 'slug' => 'recording', 'label' => 'Enregistrement'], $this->responseJson()[0]['service']);
    }

    public function testDeactivatedServiceStaysVisibleOnExistingBookingsAndExport(): void
    {
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00', 'mixing');
        $service = $this->service('mixing');
        $service->deactivate();
        static::getContainer()->get(ServiceRepositoryInterface::class)->save($service);

        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertSame('Mixage & Mastering', $this->responseJson()[0]['service']['label']);

        $this->api('GET', '/api/me/export', $customer);
        $this->assertSame('mixing', $this->responseJson()['bookings'][0]['service']);
        $this->assertSame('Mixage & Mastering', $this->responseJson()['bookings'][0]['serviceLabel']);
        $this->assertNull($this->responseJson()['bookings'][0]['priceCents']);
    }

    private function book(\App\User\Domain\Entity\User $customer, string $service, string $start, string $end): void
    {
        $this->api('POST', '/api/bookings', $customer, [
            'service' => $service,
            'startAt' => self::futureSlot($start),
            'endAt' => self::futureSlot($end),
        ]);
    }

    private function bookingCount(): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM booking');
    }
}
