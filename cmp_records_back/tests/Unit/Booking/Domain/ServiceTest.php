<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\ServiceSlug;
use App\Booking\Domain\ValueObject\TimeSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServiceTest extends TestCase
{
    public function testCreateKeepsItsAttributes(): void
    {
        $service = self::service(hourlyPrice: Money::fromCents(4500), minMinutes: 60);

        $this->assertSame('recording', $service->getSlug()->toString());
        $this->assertSame('Enregistrement', $service->getName());
        $this->assertSame(4500, $service->getHourlyPrice()?->cents());
        $this->assertSame(60, $service->getMinimumDuration()->minutes());
        $this->assertTrue($service->isActive());
        $this->assertTrue($service->isPriced());
        $this->assertSame(1, $service->getDisplayOrder());
        $this->assertNull($service->getUpdatedAt());
    }

    public function testServiceCreatedWithoutColorGetsTheDefaultColor(): void
    {
        $this->assertSame(HexColor::DEFAULT, self::service()->getColor()->toString());
    }

    public function testServiceCanBeCreatedWithAColor(): void
    {
        $service = Service::create(
            ServiceSlug::fromString('mixing'),
            'Mixage',
            '',
            null,
            MinimumDuration::ofMinutes(30),
            2,
            color: HexColor::fromString('#38bdf8'),
        );

        $this->assertSame('#38BDF8', $service->getColor()->toString());
    }

    public function testRecolorChangesTheColor(): void
    {
        $service = self::service();

        $service->recolor(HexColor::fromString('#a78bfa'));

        $this->assertSame('#A78BFA', $service->getColor()->toString());
        $this->assertNotNull($service->getUpdatedAt());
    }

    public function testServiceWithoutPriceIsNotFree(): void
    {
        $unpriced = self::service(hourlyPrice: null);
        $free = self::service(hourlyPrice: Money::zero());

        $this->assertFalse($unpriced->isPriced());
        $this->assertNull($unpriced->priceFor(self::slot('10:00', '11:00')));
        $this->assertTrue($free->isPriced());
        $this->assertSame(0, $free->priceFor(self::slot('10:00', '11:00'))?->cents());
    }

    public function testPriceForASlotIsHourlyPriceTimesDuration(): void
    {
        $service = self::service(hourlyPrice: Money::fromCents(3333));

        $this->assertSame(1667, $service->priceFor(self::slot('10:00', '10:30'))?->cents());
        $this->assertSame(5000, $service->priceFor(self::slot('10:00', '11:30'))?->cents());
        $this->assertSame(6666, $service->priceFor(self::slot('10:00', '12:00'))?->cents());
    }

    public function testInactiveServiceIsNotBookable(): void
    {
        $service = self::service();
        $service->deactivate();

        $this->expectException(ServiceNotBookableException::class);
        $this->expectExceptionMessage('Le service « Enregistrement » n\'est plus proposé à la réservation.');

        $service->assertBookableFor(self::slot('10:00', '11:00'));
    }

    public function testSlotShorterThanTheMinimumIsNotBookable(): void
    {
        $service = self::service(minMinutes: 90);

        $this->expectException(ServiceNotBookableException::class);
        $this->expectExceptionMessage('La durée minimale d\'une séance « Enregistrement » est de 1 h 30 (séance demandée : 1 h).');

        $service->assertBookableFor(self::slot('10:00', '11:00'));
    }

    public function testSlotOfExactlyTheMinimumIsBookable(): void
    {
        $service = self::service(minMinutes: 90);

        $service->assertBookableFor(self::slot('10:00', '11:30'));
        $service->assertBookableFor(self::slot('10:00', '12:00'));
        $this->addToAssertionCount(1);
    }

    public function testReactivatedServiceIsBookableAgain(): void
    {
        $service = self::service();
        $service->deactivate();
        $service->activate();

        $service->assertBookableFor(self::slot('10:00', '10:30'));
        $this->assertTrue($service->isActive());
        $this->assertNotNull($service->getUpdatedAt());
    }

    public function testUpdatesKeepTheSlug(): void
    {
        $service = self::service();

        $service->rename('  Enregistrement voix  ');
        $service->describe('Nouvelle description');
        $service->changeHourlyPrice(Money::fromCents(5000));
        $service->changeMinimumDuration(MinimumDuration::ofMinutes(120));
        $service->moveTo(5);

        $this->assertSame('recording', $service->getSlug()->toString());
        $this->assertSame('Enregistrement voix', $service->getName());
        $this->assertSame('Nouvelle description', $service->getDescription());
        $this->assertSame(5000, $service->getHourlyPrice()?->cents());
        $this->assertSame(120, $service->getMinimumDuration()->minutes());
        $this->assertSame(5, $service->getDisplayOrder());

        $service->changeHourlyPrice(null);
        $this->assertNull($service->getHourlyPrice());
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function invalidChanges(): iterable
    {
        yield 'nom vide' => [static fn () => self::service()->rename('   '), 'Le nom du service est obligatoire.'];
        yield 'nom trop long' => [static fn () => self::service()->rename(str_repeat('a', 101)), 'Le nom du service ne peut pas dépasser 100 caractères.'];
        yield 'description trop longue' => [static fn () => self::service()->describe(str_repeat('a', 1001)), 'La description ne peut pas dépasser 1000 caractères.'];
        yield 'prix trop élevé' => [static fn () => self::service()->changeHourlyPrice(Money::fromCents(1_000_001)), 'Le prix horaire ne peut pas dépasser 10 000,00 €.'];
        yield 'ordre négatif' => [static fn () => self::service()->moveTo(-1), 'L\'ordre d\'affichage doit être compris entre 0 et 9999.'];
        yield 'slug invalide' => [static fn () => ServiceSlug::fromString('Enregistrement Studio'), 'Le slug doit faire de 2 à 50 caractères : lettres minuscules sans accent, chiffres et tirets (ex. "home-studio").'];
        yield 'slug avec tiret final' => [static fn () => ServiceSlug::fromString('home-'), 'Le slug doit faire de 2 à 50 caractères : lettres minuscules sans accent, chiffres et tirets (ex. "home-studio").'];
    }

    #[DataProvider('invalidChanges')]
    public function testInvalidValuesAreRefused(callable $change, string $message): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage($message);

        $change();
    }

    private static function service(?Money $hourlyPrice = null, int $minMinutes = 30): Service
    {
        return Service::create(
            ServiceSlug::fromString('recording'),
            'Enregistrement',
            'Session d\'enregistrement',
            $hourlyPrice,
            MinimumDuration::ofMinutes($minMinutes),
            1,
        );
    }

    private static function slot(string $start, string $end): TimeSlot
    {
        $day = (new \DateTimeImmutable('+7 days'))->format('Y-m-d');

        return TimeSlot::create(new \DateTimeImmutable($day.' '.$start), new \DateTimeImmutable($day.' '.$end));
    }
}
