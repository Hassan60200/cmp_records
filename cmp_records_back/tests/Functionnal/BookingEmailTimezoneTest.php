<?php

namespace App\Tests\Functionnal;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Extension\CoreExtension;

/**
 * Les heures de séance sont stockées en heure locale du studio (Europe/Paris) : les e-mails doivent
 * les afficher telles quelles, même si le fuseau par défaut du serveur est différent (ex. UTC en CI).
 */
final class BookingEmailTimezoneTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function templates(): iterable
    {
        yield 'confirmation' => ['emails/booking_confirmation.html.twig'];
        yield 'annulation' => ['emails/booking_cancellation.html.twig'];
        yield 'confirmation d\'annulation' => ['emails/booking_cancellation_confirmation.html.twig'];
    }

    #[DataProvider('templates')]
    public function testSessionTimesAreShownInStudioLocalTime(string $template): void
    {
        self::bootKernel();
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');
        // Simule un serveur en UTC (fuseau utilisé par le filtre |date pour convertir)
        $twig->getExtension(CoreExtension::class)->setTimezone('UTC');

        $paris = new \DateTimeZone('Europe/Paris');
        $html = $twig->render($template, [
            'user' => ['firstName' => 'Jean', 'name' => 'Dupont'],
            'booking' => [
                'id' => 42,
                'serviceLabel' => 'Enregistrement',
                'startAt' => new \DateTimeImmutable('2026-12-05 10:00', $paris),
                'endAt' => new \DateTimeImmutable('2026-12-05 12:30', $paris),
                'totalTime' => 2.5,
                'createdAt' => new \DateTimeImmutable('2026-12-01 09:00', $paris),
            ],
        ]);

        self::assertStringContainsString('05/12/2026 à 10:00', $html);
        self::assertStringContainsString('05/12/2026 à 12:30', $html);
    }
}
