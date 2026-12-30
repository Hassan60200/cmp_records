<?php

namespace App\Tests\Functionnal;

use App\Tests\Support\Payment\FakePaymentGateway;
use App\User\Domain\Entity\User;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;

/**
 * Acompte en ligne (Stripe Checkout) avec le faux prestataire (FakePaymentGateway) : création PENDING avec URL de
 * paiement, webhooks signés (vraie vérification HMAC avec le secret factice de .env.test), idempotence, expiration
 * (webhook et passage planifié) qui libère le créneau, remboursement selon l'auteur et la date de l'annulation,
 * liste admin des paiements.
 */
final class StripeDepositApiTest extends ApiTestCase
{
    private const HOURLY_PRICE = 5000;
    private const DEPOSIT = 1500;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createService('studio-pro', 'Studio Pro', hourlyPriceCents: self::HOURLY_PRICE, displayOrder: 4);
    }

    public function testPricedServiceBookingIsPendingWithACheckoutUrlAndBlocksTheSlot(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->book($customer, '10:00', '11:00');

        $this->assertResponseStatusCodeSame(201);
        $json = $this->responseJson();
        $this->assertSame('pending', $json['status']);
        $this->assertSame(self::HOURLY_PRICE, $json['priceCents']);
        $this->assertSame(self::DEPOSIT, $json['depositCents']);
        $this->assertSame(FakePaymentGateway::checkoutUrlOf(FakePaymentGateway::lastSessionId()), $json['paymentUrl']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $json['paymentExpiresAt']);
        $expiresIn = (new \DateTimeImmutable($json['paymentExpiresAt'], new \DateTimeZone('Europe/Paris')))->getTimestamp() - time();
        $this->assertEqualsWithDelta(30 * 60, $expiresIn, 60, 'BOOKING_PAYMENT_TIMEOUT_MINUTES = 30 par défaut');
        // Pas d'e-mail de confirmation tant que l'acompte n'est pas payé
        $this->assertEmailCount(0);

        $request = FakePaymentGateway::sessions()[FakePaymentGateway::lastSessionId()];
        $this->assertSame(self::DEPOSIT, $request->amountCents);
        $this->assertSame($json['id'], $request->bookingNumber);
        $this->assertSame('Acompte 30 % - Studio Pro - réservation #'.$json['id'], $request->description);

        $payment = $this->paymentRow($json['id']);
        $this->assertSame('pending', $payment['status']);
        $this->assertSame(self::DEPOSIT, (int) $payment['amount_cents']);
        $this->assertSame(FakePaymentGateway::lastSessionId(), $payment['checkout_session_id']);

        // Créneau bloqué : un autre client ne peut pas le réserver, il apparaît comme pris
        $this->book($this->createUser('autre@test.com'), '10:30', '11:30');
        $this->assertResponseStatusCodeSame(409);
        $this->api('GET', '/api/booking/slots');
        $this->assertContains(self::futureSlot('10:00'), array_column($this->responseJson(), 'startAt'));
    }

    public function testUnpricedServiceIsConfirmedImmediatelyAsBefore(): void
    {
        $customer = $this->createUser('client@test.com');

        $this->api('POST', '/api/bookings', $customer, [
            'service' => 'recording',
            'startAt' => self::futureSlot('10:00'),
            'endAt' => self::futureSlot('11:00'),
        ]);

        $this->assertResponseStatusCodeSame(201);
        $json = $this->responseJson();
        $this->assertSame('confirmed', $json['status']);
        $this->assertNull($json['depositCents']);
        $this->assertNull($json['paymentUrl']);
        $this->assertNull($json['paymentExpiresAt']);
        $this->assertSame([], FakePaymentGateway::sessions());
        $this->assertEmailCount(1);
    }

    public function testGatewayOutageReturns503AndReleasesTheSlot(): void
    {
        $customer = $this->createUser('client@test.com');
        FakePaymentGateway::failFromNowOn();

        $this->book($customer, '10:00', '11:00');

        $this->assertResponseStatusCodeSame(503);
        $this->assertStringContainsString('paiement en ligne est momentanément indisponible', $this->responseJson()['message']);
        $this->assertStringNotContainsString('Fake gateway', (string) $this->client->getResponse()->getContent(), 'détail technique non exposé');

        FakePaymentGateway::failFromNowOn(false);
        $this->book($customer, '10:00', '11:00');
        $this->assertResponseStatusCodeSame(201, 'le créneau a été libéré');
    }

    public function testValidCompletedWebhookConfirmsTheBookingAndSendsTheConfirmation(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $payment = $this->paymentRow($number);

        $this->webhook($this->sessionEvent('checkout.session.completed', $payment));

        $this->assertResponseIsSuccessful();
        $this->assertSame(['received' => true, 'outcome' => 'confirmed'], $this->responseJson());
        $this->assertSame('confirmed', $this->bookingStatus($number));
        $payment = $this->paymentRow($number);
        $this->assertSame('paid', $payment['status']);
        $this->assertSame('pi_test_fake', $payment['provider_payment_id']);
        $this->assertNotNull($payment['paid_at']);

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('Confirmation de votre réservation - Studio d\'enregistrement', $email->getSubject());
        $this->assertEmailHtmlBodyContains($email, 'Acompte payé en ligne');
        $this->assertEmailHtmlBodyContains($email, '15,00 €');
        $this->assertEmailHtmlBodyContains($email, '35,00 €');
    }

    public function testDuplicateWebhookDeliveryHasNoSideEffect(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $event = $this->sessionEvent('checkout.session.completed', $this->paymentRow($number));
        $this->webhook($event);
        $this->assertResponseIsSuccessful();
        $paidAt = $this->paymentRow($number)['paid_at'];
        $checkpoint = self::emailCheckpoint();

        $this->webhook($event);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['received' => true, 'outcome' => 'already_processed'], $this->responseJson());
        self::assertEmailCountSince($checkpoint, 0);
        $this->assertSame($paidAt, $this->paymentRow($number)['paid_at']);
        $this->assertSame('confirmed', $this->bookingStatus($number));

        // Un « expired » arrivé après le paiement ne défait rien
        $this->webhook($this->sessionEvent('checkout.session.expired', $this->paymentRow($number), eventId: 'evt_late'));
        $this->assertSame('already_processed', $this->responseJson()['outcome']);
        $this->assertSame('confirmed', $this->bookingStatus($number));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidSignatures(): iterable
    {
        yield 'mauvais secret' => ['wrong-secret'];
        yield 'en-tête absent' => ['missing'];
        yield 'horodatage trop ancien (rejeu)' => ['old'];
        yield 'corps modifié après signature' => ['tampered'];
    }

    #[DataProvider('invalidSignatures')]
    public function testInvalidSignatureIsRejectedWithoutEffect(string $case): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $event = $this->sessionEvent('checkout.session.completed', $this->paymentRow($number));
        $payload = (string) json_encode($event);
        $timestamp = time();
        $secret = self::webhookSecret();
        $server = ['CONTENT_TYPE' => 'application/json'];

        $signature = match ($case) {
            'wrong-secret' => self::signature($payload, $timestamp, 'whsec_wrong_test_value'),
            'missing' => null,
            'old' => self::signature($payload, $timestamp - 600, $secret),
            'tampered' => self::signature($payload, $timestamp, $secret),
            default => throw new \LogicException($case),
        };
        if (null !== $signature) {
            $server['HTTP_STRIPE_SIGNATURE'] = $signature;
        }
        if ('tampered' === $case) {
            $payload = str_replace('"paid"', '"paid" ', $payload);
        }
        $this->client->request('POST', '/api/stripe/webhook', [], [], $server, $payload);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Signature du webhook invalide.'], $this->responseJson());
        $this->assertSame('pending', $this->bookingStatus($number));
        $this->assertSame('pending', $this->paymentRow($number)['status']);
        $this->assertEmailCount(0);
    }

    public function testExpiredWebhookCancelsTheBookingFreesTheSlotAndWarnsTheCustomer(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);

        $this->webhook($this->sessionEvent('checkout.session.expired', $this->paymentRow($number), 'unpaid'));

        $this->assertResponseIsSuccessful();
        $this->assertSame('expired', $this->responseJson()['outcome']);
        $this->assertSame('cancelled', $this->bookingStatus($number));
        $this->assertSame('expired', $this->paymentRow($number)['status']);
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame(sprintf('Réservation #%d annulée : acompte non réglé - Studio d\'enregistrement', $number), $email->getSubject());
        $this->assertEmailHtmlBodyContains($email, 'Aucun montant ne vous a été débité');

        // Le créneau est de nouveau réservable
        $this->book($this->createUser('autre@test.com'), '10:00', '11:00');
        $this->assertResponseStatusCodeSame(201);
    }

    public function testLatePaymentAfterExpirationIsRefunded(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $this->webhook($this->sessionEvent('checkout.session.expired', $this->paymentRow($number), 'unpaid', 'evt_expired'));
        $checkpoint = self::emailCheckpoint();

        $this->webhook($this->sessionEvent('checkout.session.completed', $this->paymentRow($number), eventId: 'evt_paid'));

        $this->assertResponseIsSuccessful();
        $this->assertSame('late_payment_refunded', $this->responseJson()['outcome']);
        $this->assertSame('cancelled', $this->bookingStatus($number));
        $this->assertSame('refunded', $this->paymentRow($number)['status']);
        $this->assertCount(1, FakePaymentGateway::refunds());
        $this->assertSame('pi_test_fake', FakePaymentGateway::refunds()[0]->providerPaymentId);
        self::assertEmailCountSince($checkpoint, 1);
    }

    public function testUnrelatedOrUnknownEventsAreAcknowledged(): void
    {
        $this->webhook(['id' => 'evt_other', 'object' => 'event', 'type' => 'customer.created', 'data' => ['object' => ['id' => 'cus_1', 'object' => 'customer']]]);
        $this->assertResponseIsSuccessful();
        $this->assertSame('ignored', $this->responseJson()['outcome']);

        $this->webhook($this->sessionEvent('checkout.session.completed', ['id' => null, 'checkout_session_id' => 'cs_unknown']));
        $this->assertResponseIsSuccessful();
        $this->assertSame('unknown_payment', $this->responseJson()['outcome']);
    }

    public function testWebhookIsPublicAndNotSubjectToTheBookingRateLimit(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $event = $this->sessionEvent('checkout.session.completed', $this->paymentRow($number));

        // 25 livraisons (limite de création de réservations : 20 / h) sans JWT, sans Origin
        for ($i = 0; $i < 25; ++$i) {
            $this->webhook($event);
            $this->assertResponseIsSuccessful();
        }
    }

    public function testScheduledSafetyNetCancelsOverduePendingBookings(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $recent = $this->bookPending($customer, '14:00', '15:00');
        // Échéance dépassée de plus de 5 min (le webhook n'est jamais arrivé)
        $this->connection()->executeStatement(
            'UPDATE payment p INNER JOIN booking b ON b.uuid = p.booking_id SET p.expires_at = ? WHERE b.id = ?',
            [(new \DateTimeImmutable('-10 minutes', new \DateTimeZone('Europe/Paris')))->format('Y-m-d H:i:s'), $number],
        );

        $dryRun = $this->runExpireCommand(['--dry-run' => true]);
        $this->assertStringContainsString(
            sprintf('1 réservation(s) en attente d\'acompte à annuler : réservation(s) #%d.', $number),
            (string) preg_replace('/\s+!?\s*/', ' ', $dryRun->getDisplay()),
        );
        $this->assertSame('pending', $this->bookingStatus($number));

        $tester = $this->runExpireCommand();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('1 réservation(s) annulée(s) faute de paiement', $tester->getDisplay());
        $this->assertSame('cancelled', $this->bookingStatus($number));
        $this->assertSame('expired', $this->paymentRow($number)['status']);
        $this->assertSame('pending', $this->bookingStatus($recent), 'délai non dépassé : intacte');
        $this->assertCount(1, FakePaymentGateway::expiredSessions(), 'session fermée chez Stripe');
        $this->assertEmailCount(1);

        // Le créneau est libéré
        $this->book($this->createUser('autre@test.com'), '10:00', '11:00');
        $this->assertResponseStatusCodeSame(201);
    }

    public function testScheduledSafetyNetConfirmsAPaidSessionWhoseWebhookWasLost(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $payment = $this->paymentRow($number);
        // Payée chez Stripe, mais le webhook ne s'est jamais rendu (secret faux, CLI arrêtée...)
        FakePaymentGateway::markSessionCompleted((string) $payment['checkout_session_id'], 'pi_lost_webhook');
        $this->connection()->executeStatement(
            'UPDATE payment SET expires_at = ? WHERE checkout_session_id = ?',
            [(new \DateTimeImmutable('-10 minutes', new \DateTimeZone('Europe/Paris')))->format('Y-m-d H:i:s'), $payment['checkout_session_id']],
        );

        $tester = $this->runExpireCommand();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('1 payée(s) sans webhook reçu (confirmées)', (string) preg_replace('/\s+/', ' ', $tester->getDisplay()));
        $this->assertSame('confirmed', $this->bookingStatus($number));
        $this->assertSame('paid', $this->paymentRow($number)['status']);
        $this->assertSame('pi_lost_webhook', $this->paymentRow($number)['provider_payment_id']);
        $this->assertSame([], FakePaymentGateway::expiredSessions());
        $this->assertEmailCount(1);

        // Le webhook arrive finalement : sans effet
        $this->webhook($this->sessionEvent('checkout.session.completed', $this->paymentRow($number)));
        $this->assertResponseIsSuccessful();
        $this->assertSame('already_processed', $this->responseJson()['outcome']);
        $this->assertSame('confirmed', $this->bookingStatus($number));
    }

    public function testCustomerCancellationMoreThan48HoursAheadRefundsTheDeposit(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer);
        $checkpoint = self::emailCheckpoint();

        $this->api('POST', sprintf('/api/bookings/%d/cancel', $number), $customer);

        $this->assertResponseIsSuccessful();
        $this->assertSame('refunded', $this->responseJson()['deposit']);
        $this->assertSame('refunded', $this->paymentRow($number)['status']);
        $this->assertCount(1, FakePaymentGateway::refunds());
        $this->assertSame(self::DEPOSIT, FakePaymentGateway::refunds()[0]->amountCents);
        self::assertEmailCountSince($checkpoint, 1);
        $email = self::lastSentEmail();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertEmailHtmlBodyContains($email, 'intégralement remboursé');
    }

    public function testCustomerCannotCancelWithin48HoursSoTheDepositStays(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer, day: '+1 day');

        $this->api('POST', sprintf('/api/bookings/%d/cancel', $number), $customer);

        // Règle existante inchangée : pas d'annulation par le client à moins de 48 h
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('paid', $this->paymentRow($number)['status']);
        $this->assertSame([], FakePaymentGateway::refunds());
    }

    public function testAccountDeletionWithin48HoursKeepsTheDeposit(): void
    {
        $customer = $this->createUser('client@test.com');
        $soon = $this->bookPaid($customer, day: '+1 day');
        $later = $this->bookPaid($customer, '14:00', '15:00');
        $checkpoint = self::emailCheckpoint();

        $this->api('DELETE', '/api/me', $customer, ['password' => self::PASSWORD]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame('cancelled', $this->bookingStatus($soon));
        $this->assertSame('paid', $this->paymentRow($soon)['status'], 'moins de 48 h : acompte conservé');
        $this->assertSame('refunded', $this->paymentRow($later)['status'], 'plus de 48 h : remboursé');
        $this->assertCount(1, FakePaymentGateway::refunds());
        self::assertEmailCountSince($checkpoint, 2);
        // Un e-mail par séance annulée
        $bodies = array_map(static fn ($m): string => $m instanceof Email ? (string) $m->getHtmlBody() : '', self::emailsSentSince($checkpoint));
        $this->assertCount(1, array_filter($bodies, static fn (string $b): bool => str_contains($b, 'reste acquis au studio')));
        $this->assertCount(1, array_filter($bodies, static fn (string $b): bool => str_contains($b, 'intégralement remboursé')));
    }

    public function testStudioCancellationAlwaysRefunds(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer, day: '+1 day');
        $admin = $this->createAdmin();
        $checkpoint = self::emailCheckpoint();

        $this->api('DELETE', sprintf('/api/bookings/%d', $number), $admin);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame('refunded', $this->paymentRow($number)['status']);
        $this->assertCount(1, FakePaymentGateway::refunds());
        self::assertEmailCountSince($checkpoint, 1);
        $email = self::lastSentEmail();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertEmailHtmlBodyContains($email, 'intégralement remboursé');
    }

    public function testRefundFailureCancelsNothing(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer);
        FakePaymentGateway::failFromNowOn();
        $admin = $this->createAdmin();
        $checkpoint = self::emailCheckpoint();

        $this->api('DELETE', sprintf('/api/bookings/%d', $number), $admin);

        $this->assertResponseStatusCodeSame(503);
        $this->assertSame('confirmed', $this->bookingStatus($number));
        $this->assertSame('paid', $this->paymentRow($number)['status']);
        self::assertEmailCountSince($checkpoint, 0);
    }

    public function testCancellingAPendingBookingClosesTheCheckoutSession(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);

        $this->api('POST', sprintf('/api/bookings/%d/cancel', $number), $customer);

        $this->assertResponseIsSuccessful();
        $this->assertSame('voided', $this->responseJson()['deposit']);
        $this->assertSame('expired', $this->paymentRow($number)['status']);
        $this->assertSame([FakePaymentGateway::lastSessionId()], FakePaymentGateway::expiredSessions());
    }

    public function testAdminListsPaymentsFilteredByStatus(): void
    {
        $customer = $this->createUser('client@test.com');
        $paid = $this->bookPaid($customer);
        $pending = $this->bookPending($customer, '14:00', '15:00');
        $admin = $this->createAdmin();

        $this->api('GET', '/admin/payments', $admin);

        $this->assertResponseIsSuccessful();
        $list = $this->responseJson();
        $this->assertCount(2, $list);
        $this->assertEqualsCanonicalizing([$paid, $pending], array_column(array_column($list, 'booking'), 'id'));
        $row = array_values(array_filter($list, static fn (array $p): bool => $p['booking']['id'] === $paid))[0];
        $this->assertSame('paid', $row['status']);
        $this->assertSame(self::DEPOSIT, $row['amountCents']);
        $this->assertSame('EUR', $row['currency']);
        $this->assertNotNull($row['paidAt']);
        $this->assertSame('confirmed', $row['booking']['status']);
        $this->assertSame(self::HOURLY_PRICE, $row['booking']['priceCents']);
        $this->assertSame(['slug' => 'studio-pro', 'label' => 'Studio Pro'], $row['booking']['service']);
        $this->assertSame('client@test.com', $row['customer']['email']);
        $this->assertSame('Test', $row['customer']['firstName']);

        $this->api('GET', '/admin/payments?status=pending', $admin);
        $this->assertResponseIsSuccessful();
        $this->assertSame([$pending], array_column(array_column($this->responseJson(), 'booking'), 'id'));

        $this->api('GET', '/admin/payments?status=refunded', $admin);
        $this->assertSame([], $this->responseJson());

        $this->api('GET', '/admin/payments?status=lost', $admin);
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('Statut de paiement inconnu', $this->responseJson()['message']);
    }

    public function testAdminPaymentsRequireAnAdmin(): void
    {
        $this->api('GET', '/admin/payments');
        $this->assertResponseStatusCodeSame(401);

        $this->api('GET', '/admin/payments', $this->createUser('client@test.com'));
        $this->assertResponseStatusCodeSame(403);
    }

    public function testBookingWithoutDepositExposesANullPayment(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, self::futureSlot('10:00'), self::futureSlot('11:00'));

        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertResponseIsSuccessful();
        $this->assertArrayHasKey('payment', $this->responseJson()[0]);
        $this->assertNull($this->responseJson()[0]['payment']);

        $this->api('GET', '/api/bookings/'.$booking->getNumber(), $customer);
        $this->assertResponseIsSuccessful();
        $this->assertArrayHasKey('payment', $this->responseJson());
        $this->assertNull($this->responseJson()['payment']);
    }

    public function testPendingBookingExposesItsPaymentUrlToItsOwnerAndAdmins(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $url = FakePaymentGateway::checkoutUrlOf(FakePaymentGateway::lastSessionId());
        $this->assertSame($url, $this->paymentRow($number)['checkout_url'], 'URL enregistrée avec la session');

        $payment = $this->listedPayment($customer, $number);
        $this->assertSame(['status', 'amountCents', 'expiresAt', 'paidAt', 'refundedAt', 'paymentUrl'], array_keys($payment));
        $this->assertSame('pending', $payment['status']);
        $this->assertSame(self::DEPOSIT, $payment['amountCents']);
        $this->assertSame($this->paymentRow($number)['expires_at'], $payment['expiresAt'], 'heure murale de Paris, "Y-m-d H:i:s"');
        $this->assertNull($payment['paidAt']);
        $this->assertNull($payment['refundedAt']);
        $this->assertSame($url, $payment['paymentUrl']);

        $payment = $this->resourcePayment($customer, $number);
        $this->assertSame('pending', $payment['status']);
        $this->assertSame(self::DEPOSIT, $payment['amountCents']);
        $this->assertSame(
            (new \DateTimeImmutable($this->paymentRow($number)['expires_at']))->format(\DateTimeInterface::RFC3339),
            $payment['expiresAt'],
            'même format que les autres dates de la ressource',
        );
        $this->assertNull($payment['paidAt']);
        $this->assertNull($payment['refundedAt']);
        $this->assertSame($url, $payment['paymentUrl']);

        $admin = $this->createAdmin();
        $this->assertSame($url, $this->resourcePayment($admin, $number)['paymentUrl']);
        $this->assertSame($url, $this->listedPayment($admin, $number, $customer)['paymentUrl']);
    }

    public function testAnotherCustomerCannotSeeTheBookingNorItsPayment(): void
    {
        $owner = $this->createUser('client@test.com');
        $number = $this->bookPending($owner);
        $other = $this->createUser('autre@test.com');

        $this->api('GET', '/api/bookings/'.$number, $other);
        $this->assertResponseStatusCodeSame(403);
        $this->assertStringNotContainsString('checkout.stripe.com', (string) $this->client->getResponse()->getContent());

        $this->api('GET', '/api/bookings/user/'.$owner->getId()->toInt(), $other);
        $this->assertResponseStatusCodeSame(403);
        $this->assertStringNotContainsString('checkout.stripe.com', (string) $this->client->getResponse()->getContent());
    }

    public function testPaymentUrlIsHiddenOnceTheDepositIsPaid(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer);

        foreach ([$this->listedPayment($customer, $number), $this->resourcePayment($customer, $number)] as $payment) {
            $this->assertSame('paid', $payment['status']);
            $this->assertNotNull($payment['paidAt']);
            $this->assertNull($payment['refundedAt']);
            $this->assertNull($payment['paymentUrl']);
        }
        $this->assertSame($this->paymentRow($number)['paid_at'], $this->listedPayment($customer, $number)['paidAt']);
    }

    public function testRefundedDepositExposesItsRefundDate(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPaid($customer);
        $this->api('POST', sprintf('/api/bookings/%d/cancel', $number), $customer);
        $this->assertResponseIsSuccessful();

        $payment = $this->listedPayment($customer, $number);
        $this->assertSame('refunded', $payment['status']);
        $this->assertSame($this->paymentRow($number)['refunded_at'], $payment['refundedAt']);
        $this->assertNull($payment['paymentUrl']);
        $this->assertSame('refunded', $this->resourcePayment($customer, $number)['status']);
    }

    public function testPaymentUrlIsHiddenOnceThePaymentExpired(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        $this->webhook($this->sessionEvent('checkout.session.expired', $this->paymentRow($number), 'unpaid'));
        $this->assertResponseIsSuccessful();

        foreach ([$this->listedPayment($customer, $number), $this->resourcePayment($customer, $number)] as $payment) {
            $this->assertSame('expired', $payment['status']);
            $this->assertNull($payment['paidAt']);
            $this->assertNull($payment['paymentUrl']);
        }
    }

    public function testPaymentUrlIsHiddenAfterTheDeadlineEvenBeforeTheExpirationIsProcessed(): void
    {
        $customer = $this->createUser('client@test.com');
        $number = $this->bookPending($customer);
        // Échéance passée d'une minute, ni webhook ni filet de sécurité encore passés : toujours "pending"
        $this->connection()->executeStatement(
            'UPDATE payment p INNER JOIN booking b ON b.uuid = p.booking_id SET p.expires_at = ? WHERE b.id = ?',
            [(new \DateTimeImmutable('-1 minute', new \DateTimeZone('Europe/Paris')))->format('Y-m-d H:i:s'), $number],
        );

        foreach ([$this->listedPayment($customer, $number), $this->resourcePayment($customer, $number)] as $payment) {
            $this->assertSame('pending', $payment['status']);
            $this->assertNull($payment['paymentUrl']);
        }
    }

    /**
     * Acompte de la réservation $number dans GET /api/bookings/user/{id} (liste du client $owner, lue par $as).
     *
     * @return array<string, mixed>
     */
    private function listedPayment(User $as, int $number, ?User $owner = null): array
    {
        $this->api('GET', '/api/bookings/user/'.($owner ?? $as)->getId()->toInt(), $as);
        $this->assertResponseIsSuccessful();
        $bookings = array_column($this->responseJson(), null, 'id');
        $this->assertIsArray($bookings[$number]['payment'] ?? null, 'paiement absent de la liste');

        return $bookings[$number]['payment'];
    }

    /**
     * Acompte de la réservation $number dans GET /api/bookings/{id}.
     *
     * @return array<string, mixed>
     */
    private function resourcePayment(User $as, int $number): array
    {
        $this->api('GET', '/api/bookings/'.$number, $as);
        $this->assertResponseIsSuccessful();
        $this->assertIsArray($this->responseJson()['payment'] ?? null, 'paiement absent de la ressource');

        return $this->responseJson()['payment'];
    }

    private function book(User $customer, string $start, string $end, string $day = '+7 days'): void
    {
        $this->api('POST', '/api/bookings', $customer, [
            'service' => 'studio-pro',
            'startAt' => self::futureSlot($start, $day),
            'endAt' => self::futureSlot($end, $day),
        ]);
    }

    private function bookPending(User $customer, string $start = '10:00', string $end = '11:00', string $day = '+7 days'): int
    {
        $this->book($customer, $start, $end, $day);
        $this->assertResponseStatusCodeSame(201);

        return $this->responseJson()['id'];
    }

    private function bookPaid(User $customer, string $start = '10:00', string $end = '11:00', string $day = '+7 days'): int
    {
        $number = $this->bookPending($customer, $start, $end, $day);
        $this->webhook($this->sessionEvent('checkout.session.completed', $this->paymentRow($number), eventId: 'evt_paid_'.$number));
        $this->assertResponseIsSuccessful();
        $this->assertSame('confirmed', $this->bookingStatus($number));

        return $number;
    }

    /**
     * @param array<string, mixed> $event
     */
    private function webhook(array $event): void
    {
        $payload = (string) json_encode($event);
        $this->client->request('POST', '/api/stripe/webhook', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => self::signature($payload, time(), self::webhookSecret()),
        ], $payload);
    }

    /**
     * Même format que Stripe : "t=<horodatage>,v1=<HMAC-SHA256 de "t.corps">".
     */
    private static function signature(string $payload, int $timestamp, string $secret): string
    {
        return sprintf('t=%d,v1=%s', $timestamp, hash_hmac('sha256', $timestamp.'.'.$payload, $secret));
    }

    private static function webhookSecret(): string
    {
        // Secret factice de .env.test (jamais la vraie valeur : .env.local n'est pas chargé en environnement de test)
        $secret = $_SERVER['STRIPE_WEBHOOK_SECRET'] ?? $_ENV['STRIPE_WEBHOOK_SECRET'] ?? '';
        self::assertStringStartsWith('whsec_test_only', $secret);

        return $secret;
    }

    /**
     * @param array<string, mixed> $payment ligne de la table payment
     *
     * @return array<string, mixed>
     */
    private function sessionEvent(string $type, array $payment, string $paymentStatus = 'paid', string $eventId = 'evt_test_1'): array
    {
        $paymentId = null === $payment['id'] ? null : Uuid::fromBinary($payment['id'])->toRfc4122();

        return [
            'id' => $eventId,
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => [
                'id' => $payment['checkout_session_id'],
                'object' => 'checkout.session',
                'payment_status' => $paymentStatus,
                'payment_intent' => 'paid' === $paymentStatus ? 'pi_test_fake' : null,
                'client_reference_id' => $paymentId,
                'metadata' => null === $paymentId ? [] : ['payment_id' => $paymentId],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentRow(int $bookingNumber): array
    {
        $row = $this->connection()->fetchAssociative(
            'SELECT p.* FROM payment p INNER JOIN booking b ON b.uuid = p.booking_id WHERE b.id = ?',
            [$bookingNumber],
        );
        $this->assertIsArray($row, 'paiement absent');

        return $row;
    }

    private function bookingStatus(int $number): string
    {
        return (string) $this->connection()->fetchOne('SELECT status FROM booking WHERE id = ?', [$number]);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runExpireCommand(array $options = []): CommandTester
    {
        $tester = new CommandTester((new Application(static::$kernel))->find('app:booking:expire-pending-payments'));
        $tester->execute($options);

        return $tester;
    }

    private function connection(): Connection
    {
        return self::fromContainer(Connection::class);
    }
}
