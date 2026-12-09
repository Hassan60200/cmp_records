<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Tests\Support\Payment\FakePaymentGateway;
use App\User\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mime\Email;

/**
 * Planning admin : GET /admin/planning, saisie manuelle POST /admin/bookings (override), note interne
 * PATCH /admin/bookings/{id}/note (jamais visible du client).
 */
final class AdminPlanningApiTest extends ApiTestCase
{
    private const SECRET_NOTE = 'NOTE-INTERNE-SECRETE : client difficile, exiger le solde';

    // --- Accès ---------------------------------------------------------------------------------------------------

    public function testRoutesRequireAnAdmin(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, self::at(10, '10:00'), self::at(10, '11:00'));
        $routes = [
            ['GET', '/admin/planning', null],
            ['POST', '/admin/bookings', ['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => self::iso(10, '14:00'), 'endAt' => self::iso(10, '15:00')]],
            ['PATCH', '/admin/bookings/'.$booking->getNumber().'/note', ['note' => 'x']],
        ];

        foreach ($routes as [$method, $uri, $body]) {
            $this->api($method, $uri, null, $body);
            $this->assertResponseStatusCodeSame(401, $method.' '.$uri.' sans JWT');

            $this->api($method, $uri, $customer, $body);
            $this->assertResponseStatusCodeSame(403, $method.' '.$uri.' par un client');
        }

        $this->em->clear();
        $this->assertNull($this->reload($booking)->getInternalNote());
        $this->assertCount(1, $this->bookings()->findByUser($customer->getId()), 'aucune réservation créée');
    }

    public function testForeignOriginIsRefused(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');

        $this->client->request('POST', '/admin/bookings', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($admin),
            'HTTP_ORIGIN' => 'https://evil.example',
        ], (string) json_encode(['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => self::iso(10, '10:00'), 'endAt' => self::iso(10, '11:00')]));

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Période -------------------------------------------------------------------------------------------------

    public function testInvalidPeriodsAreRefused(): void
    {
        $admin = $this->createAdmin();

        foreach ([
            'from=2026-13-01' => 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.',
            'from=2026-02-30' => 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.',
            'to=09/12/2026' => 'Le paramètre "to" doit être une date au format AAAA-MM-JJ.',
            'from[]=2026-12-01' => 'Le paramètre "from" doit être une date au format AAAA-MM-JJ.',
            'from=2026-12-10&to=2026-12-09' => 'La date de fin ("to") doit être postérieure ou égale à la date de début ("from").',
            'from=2026-12-01&to=2027-02-01' => 'La période du planning ne peut pas dépasser 62 jours (bornes incluses).',
        ] as $query => $message) {
            $this->api('GET', '/admin/planning?'.$query, $admin);
            $this->assertResponseStatusCodeSame(400, $query);
            $this->assertSame(['message' => $message], $this->responseJson(), $query);
        }

        // 62 jours bornes incluses : accepté
        $this->api('GET', '/admin/planning?from=2026-12-01&to=2027-01-31', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertCount(62, $this->responseJson()['days']);
    }

    public function testDefaultPeriodIsTheCurrentWeek(): void
    {
        $this->api('GET', '/admin/planning', $this->createAdmin());

        $this->assertResponseIsSuccessful();
        $data = $this->responseJson();
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
        $monday = $today->modify(sprintf('-%d days', (int) $today->format('N') - 1));
        $this->assertSame(['from' => $monday->format('Y-m-d'), 'to' => $monday->modify('+6 days')->format('Y-m-d'), 'timezone' => 'Europe/Paris', 'maxDays' => 62], $data['period']);
        $this->assertSame([], $data['bookings']);
        $this->assertCount(7, $data['days']);
    }

    // --- Récapitulatif exact sur un jeu connu --------------------------------------------------------------------

    public function testPlanningListsEverythingAndSummarisesEachDay(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        // 60,00 €/h : acompte 30 % = 18,00 € par heure
        $this->createService('studio', 'Studio complet', hourlyPriceCents: 6000, color: '#22C55E');
        $policy = new DepositPolicy(30, 30);

        // Jour 1 : confirmée sans tarif (2 h), acompte payé (1 h), en attente d'acompte (1 h 30)
        $a = $this->createBooking($customer, self::at(10, '10:00'), self::at(10, '12:00'));
        $b = $this->websiteBooking($customer, 10, '14:00', '15:00', $policy, 'paid');
        $c = $this->websiteBooking($customer, 10, '16:00', '17:30', $policy, 'pending');
        // Jour 2 : acompte payé puis remboursé (annulée par le studio), délai de paiement dépassé, saisie admin (2 h)
        $d = $this->websiteBooking($customer, 11, '10:00', '11:00', $policy, 'refunded');
        $e = $this->websiteBooking($customer, 11, '12:00', '13:00', $policy, 'expired');
        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'studio', 'startAt' => self::iso(11, '15:00'), 'endAt' => self::iso(11, '17:00')]);
        $this->assertResponseStatusCodeSame(201);
        $f = (int) $this->responseJson()['id'];
        $this->api('PATCH', '/admin/bookings/'.$f.'/note', $admin, ['note' => 'Vient avec un batteur']);
        $this->assertResponseIsSuccessful();
        // Jour 3 : saisie admin sans tarif (1 h), saisie admin avec prix annulée
        $g = $this->studioBooking($customer, 12, '09:00', '10:00', 'recording');
        $h = $this->studioBooking($customer, 12, '11:00', '12:00', 'studio', cancelled: true);
        // Hors période (lendemain du dernier jour)
        $this->createBooking($customer, self::at(14, '10:00'), self::at(14, '11:00'));

        $this->api('GET', sprintf('/admin/planning?from=%s&to=%s', self::day(10), self::day(13)), $admin);

        $this->assertResponseIsSuccessful();
        $data = $this->responseJson();
        $this->assertSame(['from' => self::day(10), 'to' => self::day(13), 'timezone' => 'Europe/Paris', 'maxDays' => 62], $data['period']);

        $this->assertSame(
            [$a->getNumber(), $b->getNumber(), $c->getNumber(), $d->getNumber(), $e->getNumber(), $f, $g->getNumber(), $h->getNumber()],
            array_column($data['bookings'], 'id'),
            'tous statuts, triées par début',
        );
        $byId = array_column($data['bookings'], null, 'id');

        $this->assertSame([
            'id' => $b->getNumber(),
            'startAt' => self::iso(10, '14:00'),
            'endAt' => self::iso(10, '15:00'),
            'durationMinutes' => 60,
            'status' => 'confirmed',
            'origin' => 'website',
            'service' => ['slug' => 'studio', 'name' => 'Studio complet', 'color' => '#22C55E'],
            'priceCents' => 6000,
            'deposit' => ['status' => 'paid', 'amountCents' => 1800],
            'customer' => ['id' => $customer->getId()->toInt(), 'firstName' => 'Test', 'lastName' => 'User', 'email' => 'client@test.com', 'phone' => '0600000000', 'deleted' => false],
            'internalNote' => null,
            'createdAt' => $byId[$b->getNumber()]['createdAt'],
        ], $byId[$b->getNumber()]);
        $this->assertNull($byId[$a->getNumber()]['deposit'], 'sans tarif : pas d\'acompte');
        $this->assertNull($byId[$a->getNumber()]['priceCents']);
        $this->assertSame(['status' => 'pending', 'amountCents' => 2700], $byId[$c->getNumber()]['deposit']);
        $this->assertSame('pending', $byId[$c->getNumber()]['status']);
        $this->assertSame(['status' => 'refunded', 'amountCents' => 1800], $byId[$d->getNumber()]['deposit']);
        $this->assertSame(['status' => 'expired', 'amountCents' => 1800], $byId[$e->getNumber()]['deposit']);
        $this->assertSame('cancelled', $byId[$e->getNumber()]['status']);
        $this->assertSame('admin', $byId[$f]['origin']);
        $this->assertSame('confirmed', $byId[$f]['status']);
        $this->assertSame(12000, $byId[$f]['priceCents']);
        $this->assertSame(['status' => 'due_at_studio', 'amountCents' => 3600], $byId[$f]['deposit']);
        $this->assertSame('Vient avec un batteur', $byId[$f]['internalNote']);
        $this->assertNull($byId[$g->getNumber()]['deposit'], 'saisie admin sans tarif : rien à régler');
        $this->assertSame('admin', $byId[$g->getNumber()]['origin']);
        $this->assertNull($byId[$h->getNumber()]['deposit'], 'saisie admin annulée : plus rien à régler');

        $zero = ['confirmedBookings' => 0, 'pendingBookings' => 0, 'cancelledBookings' => 0, 'bookedMinutes' => 0,
            'depositsCollectedCents' => 0, 'depositsRefundedCents' => 0, 'depositsNetCents' => 0,
            'depositsAwaitingPaymentCents' => 0, 'depositsDueAtStudioCents' => 0, 'depositsOutstandingCents' => 0];
        $this->assertSame([
            ['date' => self::day(10)] + array_replace($zero, [
                'confirmedBookings' => 2, 'pendingBookings' => 1, 'bookedMinutes' => 180,
                'depositsCollectedCents' => 1800, 'depositsNetCents' => 1800,
                'depositsAwaitingPaymentCents' => 2700, 'depositsOutstandingCents' => 2700,
            ]),
            ['date' => self::day(11)] + array_replace($zero, [
                'confirmedBookings' => 1, 'cancelledBookings' => 2, 'bookedMinutes' => 120,
                // Acompte remboursé : encaissé puis remboursé (même règle que les statistiques), net 0
                'depositsCollectedCents' => 1800, 'depositsRefundedCents' => 1800, 'depositsNetCents' => 0,
                'depositsDueAtStudioCents' => 3600, 'depositsOutstandingCents' => 3600,
            ]),
            ['date' => self::day(12)] + array_replace($zero, [
                'confirmedBookings' => 1, 'cancelledBookings' => 1, 'bookedMinutes' => 60,
            ]),
            ['date' => self::day(13)] + $zero,
        ], $data['days']);
        $this->assertSame(array_replace($zero, [
            'confirmedBookings' => 4, 'pendingBookings' => 1, 'cancelledBookings' => 3, 'bookedMinutes' => 360,
            'depositsCollectedCents' => 3600, 'depositsRefundedCents' => 1800, 'depositsNetCents' => 1800,
            'depositsAwaitingPaymentCents' => 2700, 'depositsDueAtStudioCents' => 3600, 'depositsOutstandingCents' => 6300,
        ]), $data['totals']);
    }

    public function testClosuresOverlappingThePeriodAreListedLikeTheAdminClosuresRoute(): void
    {
        $admin = $this->createAdmin();
        $this->api('POST', '/admin/closures', $admin, ['allDay' => true, 'startDate' => self::day(11), 'reason' => 'vacation', 'comment' => 'Congés']);
        $this->assertResponseStatusCodeSame(201);
        $closure = $this->responseJson()['closure'];
        $this->api('POST', '/admin/closures', $admin, ['allDay' => true, 'startDate' => self::day(20), 'reason' => 'maintenance']);

        $this->api('GET', sprintf('/admin/planning?from=%s&to=%s', self::day(10), self::day(12)), $admin);

        $this->assertResponseIsSuccessful();
        $this->assertSame([$closure], $this->responseJson()['closures']);
    }

    // --- Saisie manuelle -----------------------------------------------------------------------------------------

    public function testStudioEntryIsConfirmedWithoutPaymentAndTheCustomerIsEmailed(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createService('studio', 'Studio complet', hourlyPriceCents: 6000);

        $this->api('POST', '/admin/bookings', $admin, [
            'customerId' => $customer->getId()->toInt(), 'service' => 'studio', 'startAt' => self::iso(10, '10:00'), 'endAt' => self::iso(10, '12:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
        $data = $this->responseJson();
        $this->assertSame('Réservation enregistrée et confirmée.', $data['message']);
        $this->assertSame('confirmed', $data['status']);
        $this->assertSame('admin', $data['origin']);
        $this->assertSame(12000, $data['priceCents']);
        $this->assertSame(['status' => 'due_at_studio', 'amountCents' => 3600], $data['deposit']);
        $this->assertSame(['slug' => 'studio', 'name' => 'Studio complet', 'color' => '#94A3B8'], $data['service']);
        $this->assertSame($customer->getId()->toInt(), $data['customer']['id']);
        $this->assertNull($data['internalNote']);
        $this->assertSame([], FakePaymentGateway::sessions(), 'aucune session Stripe');
        $this->assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM payment'));

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('client@test.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Confirmation de votre réservation - Studio d\'enregistrement', $email->getSubject());
        $this->assertEmailHtmlBodyContains($email, 'Acompte à régler au studio');
        $this->assertEmailHtmlBodyContains($email, '36,00');
        $this->assertEmailHtmlBodyContains($email, '84,00');
        $this->assertEmailHtmlBodyNotContains($email, 'checkout.stripe.com');
        $this->assertEmailHtmlBodyNotContains($email, 'Acompte payé en ligne');

        // Côté client : confirmée, aucun paiement, origine non exposée
        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $list = $this->responseJson();
        $this->assertSame('confirmed', $list[0]['status']);
        $this->assertNull($list[0]['payment']);
        $this->assertArrayNotHasKey('origin', $list[0]);
    }

    public function testUnpricedStudioEntryEmailHasNoDeposit(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/admin/bookings', $this->createAdmin(), [
            'customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => self::iso(10, '10:00'), 'endAt' => self::iso(10, '11:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertNull($this->responseJson()['deposit']);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertEmailHtmlBodyContains($email, 'tarif communiqué par le studio');
        $this->assertEmailHtmlBodyNotContains($email, 'Acompte à régler au studio');
    }

    public function testOutsideOpeningHoursIsRefusedWithoutOverrideAndAcceptedWithIt(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $body = ['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => self::iso(10, '22:00'), 'endAt' => self::iso(10, '23:30')];

        $this->api('POST', '/admin/bookings', $admin, $body);
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('en dehors des horaires d\'ouverture', $this->responseJson()['message']);

        $this->api('POST', '/admin/bookings', $admin, $body + ['override' => false]);
        $this->assertResponseStatusCodeSame(400);

        // Booléen strict
        $this->api('POST', '/admin/bookings', $admin, $body + ['override' => 'true']);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le champ "override" doit être un booléen (true pour déroger aux horaires d\'ouverture).'], $this->responseJson());
        $this->assertEmailCount(0);

        $this->api('POST', '/admin/bookings', $admin, $body + ['override' => true]);
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('confirmed', $this->responseJson()['status']);

        // Le créneau est désormais pris pour le site aussi
        $this->api('GET', sprintf('/api/booking/slots?from=%s&to=%s', self::day(10), self::day(11)));
        $this->assertSame([self::iso(10, '22:00')], array_column($this->responseJson(), 'startAt'));
    }

    public function testOverlapIsRefusedEvenWithOverride(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, self::at(10, '21:00'), self::at(10, '22:00'));

        $this->api('POST', '/admin/bookings', $admin, [
            'customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => self::iso(10, '21:30'), 'endAt' => self::iso(10, '23:00'), 'override' => true,
        ]);

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(['message' => 'Ce créneau est déjà réservé.'], $this->responseJson());
        $this->assertCount(1, $this->bookings()->findByUser($customer->getId()));
        $this->assertEmailCount(0);
    }

    public function testOverrideDoesNotLiftClosuresGridNorPastSlots(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->api('POST', '/admin/closures', $admin, ['allDay' => true, 'startDate' => self::day(10), 'reason' => 'vacation']);
        $base = ['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'override' => true];

        $this->api('POST', '/admin/bookings', $admin, $base + ['startAt' => self::iso(10, '07:00'), 'endAt' => self::iso(10, '08:00')]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('Le studio est fermé le', $this->responseJson()['message']);

        $this->api('POST', '/admin/bookings', $admin, $base + ['startAt' => self::iso(11, '07:15'), 'endAt' => self::iso(11, '08:00')]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('tranches de 30 minutes', $this->responseJson()['message']);

        $this->api('POST', '/admin/bookings', $admin, $base + ['startAt' => self::iso(11, '23:00'), 'endAt' => self::iso(12, '01:00')]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('au plus tard à minuit', $this->responseJson()['message']);

        $this->api('POST', '/admin/bookings', $admin, $base + ['startAt' => self::iso(-1, '10:00'), 'endAt' => self::iso(-1, '11:00')]);
        $this->assertResponseStatusCodeSame(400);

        $this->assertSame([], $this->bookings()->findByUser($customer->getId()));
    }

    public function testCustomerAndServiceAreChecked(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $slot = ['startAt' => self::iso(10, '10:00'), 'endAt' => self::iso(10, '11:00')];

        $this->api('POST', '/admin/bookings', $admin, ['customerId' => 999999, 'service' => 'recording'] + $slot);
        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(['message' => 'Client #999999 introuvable (compte inexistant ou supprimé).'], $this->responseJson());

        $deleted = $this->createUser('deleted@test.com');
        $this->em->getConnection()->executeStatement('UPDATE users SET deleted_at = NOW() WHERE id = ?', [$deleted->getId()->toInt()]);
        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $deleted->getId()->toInt(), 'service' => 'recording'] + $slot);
        $this->assertResponseStatusCodeSame(404);

        $this->api('POST', '/admin/bookings', $admin, ['customerId' => (string) $customer->getId()->toInt(), 'service' => 'recording'] + $slot);
        $this->assertResponseStatusCodeSame(400);

        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'karaoke'] + $slot);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Service inconnu : "karaoke".'], $this->responseJson());

        $this->createService('old', 'Ancien service', active: false);
        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'old'] + $slot);
        $this->assertResponseStatusCodeSame(400);

        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'startAt' => '2030-01-01 10:00', 'endAt' => self::iso(10, '11:00')]);
        $this->assertResponseStatusCodeSame(400);

        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'recording', 'note' => 'x'] + $slot);
        $this->assertResponseStatusCodeSame(400, 'champ inconnu');

        $this->assertSame([], $this->bookings()->findByUser($customer->getId()));
        $this->assertEmailCount(0);
    }

    public function testStudioEntryFollowsTheUsualLifecycle(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createService('studio', 'Studio complet', hourlyPriceCents: 6000);

        // Demain : rappel de la veille envoyé (réservation confirmée)
        $tomorrow = (new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'studio', 'startAt' => $tomorrow.'T10:00:00', 'endAt' => $tomorrow.'T11:00:00']);
        $this->assertResponseStatusCodeSame(201);
        $soon = (int) $this->responseJson()['id'];
        $tester = new CommandTester((new Application(self::$kernel))->find('app:booking:send-reminders'));
        $tester->execute([]);
        $this->assertStringContainsString('1 rappel(s) envoyé(s)', $tester->getDisplay());

        // Annulation par le studio : rien à rembourser
        $this->api('DELETE', '/api/bookings/'.$soon, $admin);
        $this->assertResponseStatusCodeSame(204);
        $this->assertSame([], FakePaymentGateway::refunds());

        // Annulation par le client à plus de 48 h : possible, aucun acompte en jeu
        $this->api('POST', '/admin/bookings', $admin, ['customerId' => $customer->getId()->toInt(), 'service' => 'studio', 'startAt' => self::iso(10, '10:00'), 'endAt' => self::iso(10, '11:00')]);
        $later = (int) $this->responseJson()['id'];
        $this->api('POST', '/api/bookings/'.$later.'/cancel', $customer);
        $this->assertResponseIsSuccessful();
        $this->assertSame('none', $this->responseJson()['deposit']);
    }

    // --- Note interne --------------------------------------------------------------------------------------------

    public function testNoteIsSetReplacedAndCleared(): void
    {
        $admin = $this->createAdmin();
        $booking = $this->createBooking($this->createUser('client@test.com'), self::at(10, '10:00'), self::at(10, '11:00'));
        $uri = '/admin/bookings/'.$booking->getNumber().'/note';

        $this->api('PATCH', $uri, $admin, ['note' => '  Batteur + bassiste  ']);
        $this->assertResponseIsSuccessful();
        $this->assertSame(['id' => $booking->getNumber(), 'internalNote' => 'Batteur + bassiste'], $this->responseJson());

        // 1000 caractères multioctets : acceptés ; 1001 : refusés
        $this->api('PATCH', $uri, $admin, ['note' => str_repeat('é', 1000)]);
        $this->assertResponseIsSuccessful();
        $this->api('PATCH', $uri, $admin, ['note' => str_repeat('é', 1001)]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'La note interne ne peut pas dépasser 1000 caractères.'], $this->responseJson());
        $this->em->clear();
        $this->assertSame(str_repeat('é', 1000), $this->reload($booking)->getInternalNote()?->toString(), 'note précédente conservée');

        $this->api('PATCH', $uri, $admin, ['note' => '']);
        $this->assertResponseIsSuccessful();
        $this->assertNull($this->responseJson()['internalNote']);
        $this->api('PATCH', $uri, $admin, ['note' => 'Encore']);
        $this->api('PATCH', $uri, $admin, ['note' => null]);
        $this->assertSame(['id' => $booking->getNumber(), 'internalNote' => null], $this->responseJson());

        foreach ([[], ['note' => 42], ['note' => ['a']]] as $body) {
            $this->api('PATCH', $uri, $admin, $body);
            $this->assertResponseStatusCodeSame(400, (string) json_encode($body));
        }

        $this->api('PATCH', '/admin/bookings/999999/note', $admin, ['note' => 'x']);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testNoteIsNeverVisibleToTheCustomer(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, self::at(10, '10:00'), self::at(10, '11:00'));
        $this->api('PATCH', '/admin/bookings/'.$booking->getNumber().'/note', $admin, ['note' => self::SECRET_NOTE]);
        $this->assertResponseIsSuccessful();

        $clientRoutes = [
            '/api/bookings/user/'.$customer->getId()->toInt(),
            '/api/bookings/'.$booking->getNumber(),
            '/api/me/export',
            sprintf('/api/booking/slots?from=%s&to=%s', self::day(9), self::day(11)),
        ];
        foreach ($clientRoutes as $uri) {
            $this->api('GET', $uri, $customer);
            $this->assertResponseIsSuccessful($uri);
            $content = (string) $this->client->getResponse()->getContent();
            $this->assertStringNotContainsString('NOTE-INTERNE-SECRETE', $content, $uri);
            $this->assertStringNotContainsStringIgnoringCase('internalNote', $content, $uri);
            $this->assertStringNotContainsStringIgnoringCase('internal_note', $content, $uri);
        }
        // updatedAt (visible du client) inchangé par la note
        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertNull($this->responseJson()[0]['updatedAt']);

        // Liste admin historique (vue partagée avec les routes client) : pas de note non plus
        $this->api('GET', '/admin/bookings', $admin);
        $this->assertStringNotContainsString('NOTE-INTERNE-SECRETE', (string) $this->client->getResponse()->getContent());

        // E-mails : annulation par le client et confirmation d'une saisie admin annotée ne contiennent pas la note
        $this->api('POST', '/api/bookings/'.$booking->getNumber().'/cancel', $customer);
        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('NOTE-INTERNE-SECRETE', (string) $this->client->getResponse()->getContent());
        foreach ($this->getMailerMessages() as $message) {
            $this->assertInstanceOf(Email::class, $message);
            $this->assertStringNotContainsString('NOTE-INTERNE-SECRETE', (string) $message->getHtmlBody());
        }
        $this->assertEmailCount(1);
    }

    // --- Helpers -------------------------------------------------------------------------------------------------

    /**
     * Réservation du site sur le service « studio » (avec prix), avec son paiement d'acompte dans l'état voulu :
     * paid (confirmée), pending (en attente), refunded (payée puis annulée par le studio), expired (délai dépassé).
     */
    private function websiteBooking(User $customer, int $day, string $start, string $end, DepositPolicy $policy, string $state): Booking
    {
        $now = new \DateTimeImmutable();
        $booking = Booking::create($customer->getId(), TimeSlot::create(new \DateTimeImmutable(self::at($day, $start)), new \DateTimeImmutable(self::at($day, $end))), $this->service('studio'), $policy);
        $this->bookings()->save($booking);
        $deposit = $policy->depositFor($booking->getPrice()) ?? throw new \LogicException('acompte attendu');
        $payment = Payment::requestDeposit($booking->getId(), $deposit, $now, $now->modify('+30 minutes'));

        if (\in_array($state, ['paid', 'refunded'], true)) {
            $payment->markPaid('pi_test', $now);
            $booking->confirmPayment($now);
        }
        if ('refunded' === $state) {
            $booking->cancelByAdmin($now);
            $payment->markRefunded('re_test', $now);
        }
        if ('expired' === $state) {
            $payment->expire($now);
            $booking->expireUnpaid($now);
        }
        $this->bookings()->save($booking);
        static::getContainer()->get(PaymentRepositoryInterface::class)->save($payment);

        return $booking;
    }

    private function studioBooking(User $customer, int $day, string $start, string $end, string $service, bool $cancelled = false): Booking
    {
        $booking = Booking::recordByStudio($customer->getId(), TimeSlot::create(new \DateTimeImmutable(self::at($day, $start)), new \DateTimeImmutable(self::at($day, $end))), $this->service($service));
        if ($cancelled) {
            $booking->cancelByAdmin();
        }
        $this->bookings()->save($booking);

        return $booking;
    }

    private function bookings(): BookingRepositoryInterface
    {
        return static::getContainer()->get(BookingRepositoryInterface::class);
    }

    private function reload(Booking $booking): Booking
    {
        return $this->bookings()->findById($booking->getId()) ?? throw new \LogicException('réservation introuvable');
    }

    /** Jour J + $offset (heure de Paris), "YYYY-MM-DD". */
    private static function day(int $offset): string
    {
        return (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')))->modify(sprintf('%+d days', $offset))->format('Y-m-d');
    }

    /** "YYYY-MM-DD HH:MM" (heure murale de Paris, fuseau PHP par défaut des tests). */
    private static function at(int $offset, string $time): string
    {
        return self::day($offset).' '.$time;
    }

    /** Format de l'API : "YYYY-MM-DDTHH:MM:SS". */
    private static function iso(int $offset, string $time): string
    {
        return self::day($offset).'T'.$time.':00';
    }
}
