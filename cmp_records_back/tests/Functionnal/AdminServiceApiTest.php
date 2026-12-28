<?php

namespace App\Tests\Functionnal;

use App\User\Domain\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Administration des services : GET/POST/PATCH/DELETE /admin/services (ROLE_ADMIN, Origin contrôlée).
 */
final class AdminServiceApiTest extends ApiTestCase
{
    private const FRONT = 'http://localhost:3000';

    public function testAdminListsAllServicesWithTheirBookingCount(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00', 'mixing');
        $this->createBooking($customer, '+4 days 10:00', '+4 days 11:00', 'mixing');
        $this->createService('karaoke', 'Karaoké', hourlyPriceCents: 1500, displayOrder: 4, active: false);

        $this->write('GET', '/admin/services', $admin);

        $this->assertResponseIsSuccessful();
        $services = $this->responseJson();
        $this->assertSame(['recording', 'mixing', 'production', 'karaoke'], array_column($services, 'slug'));
        $this->assertSame([0, 2, 0, 0], array_column($services, 'bookingsCount'));
        $this->assertSame([true, true, true, false], array_column($services, 'active'));
        $this->assertSame(
            ['id', 'slug', 'name', 'description', 'hourlyPriceCents', 'currency', 'priced', 'minDurationMinutes', 'active', 'displayOrder', 'color', 'bookingsCount', 'createdAt', 'updatedAt'],
            array_keys($services[0]),
        );
        $this->assertNull($services[0]['hourlyPriceCents']);
        $this->assertSame(1500, $services[3]['hourlyPriceCents']);
        $this->assertSame([self::RECORDING_COLOR, self::MIXING_COLOR, self::PRODUCTION_COLOR, '#94A3B8'], array_column($services, 'color'));
    }

    public function testAdminCreatesAServiceWithASlugDeducedFromItsName(): void
    {
        $admin = $this->createAdmin();

        $this->write('POST', '/admin/services', $admin, [
            'name' => 'Mastering Électro',
            'description' => 'Mastering seul',
            'hourlyPriceCents' => 4550,
            'minDurationMinutes' => 60,
        ]);

        $this->assertResponseStatusCodeSame(201);
        $service = $this->responseJson();
        $this->assertSame('mastering-electro', $service['slug']);
        $this->assertSame('Mastering Électro', $service['name']);
        $this->assertSame(4550, $service['hourlyPriceCents']);
        $this->assertSame('EUR', $service['currency']);
        $this->assertTrue($service['priced']);
        $this->assertSame(60, $service['minDurationMinutes']);
        $this->assertTrue($service['active']);
        $this->assertSame(4, $service['displayOrder'], 'après le dernier service');
        $this->assertSame(0, $service['bookingsCount']);
        $this->assertSame('#94A3B8', $service['color'], 'couleur facultative : couleur par défaut');

        // Aussitôt proposé au public
        $this->api('GET', '/api/booking/services');
        $this->assertContains('mastering-electro', array_column($this->responseJson(), 'id'));
    }

    public function testAdminCreatesAServiceWithoutPriceAndAnExplicitSlug(): void
    {
        $admin = $this->createAdmin();

        $this->write('POST', '/admin/services', $admin, ['name' => 'Podcast', 'slug' => 'podcast-pro', 'hourlyPriceCents' => null, 'displayOrder' => 0]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('podcast-pro', $this->responseJson()['slug']);
        $this->assertNull($this->responseJson()['hourlyPriceCents']);
        $this->assertFalse($this->responseJson()['priced']);
        $this->assertSame(30, $this->responseJson()['minDurationMinutes']);
    }

    public function testAdminCreatesAServiceWithAColor(): void
    {
        $this->write('POST', '/admin/services', $this->createAdmin(), ['name' => 'Podcast', 'color' => '#22c55e']);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('#22C55E', $this->responseJson()['color'], 'casse normalisée en majuscules');
    }

    public function testAdminChangesTheColorOfAService(): void
    {
        $admin = $this->createAdmin();
        $id = $this->service('mixing')->getId()->toRfc4122();

        $this->write('PATCH', '/admin/services/'.$id, $admin, ['color' => '#a78bfa']);

        $this->assertResponseIsSuccessful();
        $this->assertSame('#A78BFA', $this->responseJson()['color']);
        $this->assertNotNull($this->responseJson()['updatedAt']);

        // Relue par la liste admin et le catalogue public ; les autres champs et services sont inchangés
        $this->write('GET', '/admin/services', $admin);
        $this->assertSame(
            ['recording' => self::RECORDING_COLOR, 'mixing' => '#A78BFA', 'production' => self::PRODUCTION_COLOR],
            array_column($this->responseJson(), 'color', 'slug'),
        );
        $this->assertSame('Mixage & Mastering', $this->responseJson()[1]['name']);
        $this->api('GET', '/api/booking/services');
        $this->assertSame('#A78BFA', array_column($this->responseJson(), 'color', 'id')['mixing']);
        $this->assertSame('#A78BFA', $this->em->getConnection()->fetchOne('SELECT color FROM service WHERE slug = ?', ['mixing']));
    }

    public function testSlugMustBeUnique(): void
    {
        $admin = $this->createAdmin();

        $this->write('POST', '/admin/services', $admin, ['name' => 'Enregistrement bis', 'slug' => 'recording']);

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(['message' => 'Le slug "recording" est déjà utilisé par un autre service.'], $this->responseJson());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidCreations(): iterable
    {
        yield 'nom absent' => [['hourlyPriceCents' => 1000], 'Le champ "name" est obligatoire.'];
        yield 'nom vide' => [['name' => '  ', 'slug' => 'vide'], 'Le nom du service est obligatoire.'];
        yield 'prix en euros décimaux' => [['name' => 'Test', 'hourlyPriceCents' => 45.5], 'Le champ "hourlyPriceCents" doit être un nombre entier de centimes TTC (ex. 4500 pour 45,00 €), ou null pour un service sans tarif.'];
        yield 'prix en chaîne' => [['name' => 'Test', 'hourlyPriceCents' => '4500'], 'Le champ "hourlyPriceCents" doit être un nombre entier de centimes TTC (ex. 4500 pour 45,00 €), ou null pour un service sans tarif.'];
        yield 'prix négatif' => [['name' => 'Test', 'hourlyPriceCents' => -100], 'Le prix horaire ne peut pas être négatif.'];
        yield 'prix trop élevé' => [['name' => 'Test', 'hourlyPriceCents' => 1_000_001], 'Le prix horaire ne peut pas dépasser 10 000,00 €.'];
        yield 'durée pas multiple de 30' => [['name' => 'Test', 'minDurationMinutes' => 45], 'La durée minimale doit être un multiple de 30 minutes, entre 30 minutes et 24 heures.'];
        yield 'durée nulle' => [['name' => 'Test', 'minDurationMinutes' => 0], 'La durée minimale doit être un multiple de 30 minutes, entre 30 minutes et 24 heures.'];
        yield 'slug invalide' => [['name' => 'Test', 'slug' => 'Mon Service'], 'Le slug doit faire de 2 à 50 caractères : lettres minuscules sans accent, chiffres et tirets (ex. "home-studio").'];
        yield 'actif non booléen' => [['name' => 'Test', 'active' => 'oui'], 'Le champ "active" doit être un booléen.'];
        yield 'couleur invalide' => [['name' => 'Test', 'color' => 'bleu'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur null' => [['name' => 'Test', 'color' => null], 'Le champ "color" doit être une chaîne de caractères.'];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidCreations')]
    public function testInvalidCreationIsRefused(array $body, string $message): void
    {
        $this->write('POST', '/admin/services', $this->createAdmin(), $body);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => $message], $this->responseJson());
    }

    public function testAdminSetsAPriceLaterWithoutChangingExistingBookings(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00', 'recording');
        $id = $this->service('recording')->getId()->toRfc4122();

        $this->write('PATCH', '/admin/services/'.$id, $admin, ['hourlyPriceCents' => 4000, 'minDurationMinutes' => 60, 'name' => 'Enregistrement studio']);

        $this->assertResponseIsSuccessful();
        $service = $this->responseJson();
        $this->assertSame('recording', $service['slug']);
        $this->assertSame('Enregistrement studio', $service['name']);
        $this->assertSame(4000, $service['hourlyPriceCents']);
        $this->assertSame(60, $service['minDurationMinutes']);
        $this->assertSame(1, $service['bookingsCount']);
        $this->assertNotNull($service['updatedAt']);

        // Réservation antérieure : toujours sans prix ; nouvelle réservation : 1 h 30 à 40 €/h = 60 €
        $this->api('POST', '/api/bookings', $customer, ['service' => 'recording', 'startAt' => self::futureSlot('14:00'), 'endAt' => self::futureSlot('15:30')]);
        $this->assertResponseStatusCodeSame(201);
        $this->api('GET', '/api/bookings/user/'.$customer->getId()->toInt(), $customer);
        $this->assertSame([null, 6000], array_column($this->responseJson(), 'priceCents'));
        $this->assertSame('Enregistrement studio', $this->responseJson()[0]['service']['label']);

        // Retour à « sans tarif »
        $this->write('PATCH', '/admin/services/'.$id, $admin, ['hourlyPriceCents' => null]);
        $this->assertResponseIsSuccessful();
        $this->assertNull($this->responseJson()['hourlyPriceCents']);
        $this->assertSame(60, $this->responseJson()['minDurationMinutes'], 'champs absents inchangés');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidUpdates(): iterable
    {
        yield 'slug modifié' => [['slug' => 'enregistrement'], 'Le slug d\'un service ne peut pas être modifié.'];
        yield 'champ inconnu' => [['price' => 4000], 'Champ inconnu : "price".'];
        yield 'corps vide' => [[], 'Corps JSON invalide : attendu un objet avec les champs à modifier.'];
        yield 'nom null' => [['name' => null], 'Le champ "name" doit être une chaîne de caractères.'];
        yield 'durée invalide' => [['minDurationMinutes' => 20], 'La durée minimale doit être un multiple de 30 minutes, entre 30 minutes et 24 heures.'];
        yield 'ordre négatif' => [['displayOrder' => -1], 'L\'ordre d\'affichage doit être compris entre 0 et 9999.'];
        yield 'couleur sans dièse' => [['color' => '38BDF8'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur courte' => [['color' => '#FFF'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur avec alpha' => [['color' => '#38BDF880'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur non hexadécimale' => [['color' => '#GGGGGG'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur nom CSS' => [['color' => 'red'], 'La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").'];
        yield 'couleur null' => [['color' => null], 'Le champ "color" doit être une chaîne de caractères.'];
        yield 'couleur nombre' => [['color' => 0x38BDF8], 'Le champ "color" doit être une chaîne de caractères.'];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidUpdates')]
    public function testInvalidUpdateIsRefused(array $body, string $message): void
    {
        $id = $this->service('recording')->getId()->toRfc4122();

        $this->write('PATCH', '/admin/services/'.$id, $this->createAdmin(), $body);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => $message], $this->responseJson());
        // Rien n'est enregistré
        $this->assertSame(self::RECORDING_COLOR, $this->em->getConnection()->fetchOne('SELECT color FROM service WHERE slug = ?', ['recording']));
    }

    public function testSameSlugIsAcceptedInAnUpdate(): void
    {
        $id = $this->service('recording')->getId()->toRfc4122();

        $this->write('PATCH', '/admin/services/'.$id, $this->createAdmin(), ['slug' => 'recording', 'displayOrder' => 7]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(7, $this->responseJson()['displayOrder']);
    }

    public function testUnknownServiceGives404(): void
    {
        $admin = $this->createAdmin();

        $this->write('PATCH', '/admin/services/4a0e1b8c-1f63-4a8e-9d43-6c0a4d0f6d11', $admin, ['name' => 'X']);
        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(['message' => 'Service introuvable.'], $this->responseJson());

        $this->write('DELETE', '/admin/services/pas-un-uuid', $admin);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeactivatedServiceIsHiddenFromCustomersAndRefused(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $id = $this->service('production')->getId()->toRfc4122();

        $this->write('PATCH', '/admin/services/'.$id, $admin, ['active' => false]);
        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->responseJson()['active']);

        $this->api('GET', '/api/booking/services');
        $this->assertSame(['recording', 'mixing'], array_column($this->responseJson(), 'id'));

        $this->api('POST', '/api/bookings', $customer, ['service' => 'production', 'startAt' => self::futureSlot('10:00'), 'endAt' => self::futureSlot('11:00')]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame(['message' => 'Le service « Production » n\'est plus proposé à la réservation.'], $this->responseJson());

        // Réactivation
        $this->write('PATCH', '/admin/services/'.$id, $admin, ['active' => true]);
        $this->api('POST', '/api/bookings', $customer, ['service' => 'production', 'startAt' => self::futureSlot('10:00'), 'endAt' => self::futureSlot('11:00')]);
        $this->assertResponseStatusCodeSame(201);
    }

    public function testDeletingANeverBookedServiceRemovesIt(): void
    {
        $admin = $this->createAdmin();
        $id = $this->createService('karaoke', 'Karaoké')->getId()->toRfc4122();

        $this->write('DELETE', '/admin/services/'.$id, $admin);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['outcome' => 'deleted', 'message' => 'Service supprimé.'], $this->responseJson());
        $this->write('GET', '/admin/services', $admin);
        $this->assertNotContains('karaoke', array_column($this->responseJson(), 'slug'));
    }

    public function testDeletingABookedServiceDeactivatesItInstead(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createUser('client@test.com');
        $this->createBooking($customer, '+3 days 10:00', '+3 days 11:00', 'mixing');
        $id = $this->service('mixing')->getId()->toRfc4122();

        $this->write('DELETE', '/admin/services/'.$id, $admin);

        $this->assertResponseIsSuccessful();
        $body = $this->responseJson();
        $this->assertSame('deactivated', $body['outcome']);
        $this->assertSame('Des réservations sont rattachées à ce service : il a été désactivé au lieu d\'être supprimé.', $body['message']);
        $this->assertFalse($body['service']['active']);
        $this->assertSame(1, $body['service']['bookingsCount']);

        // Toujours affiché dans les réservations existantes
        $this->write('GET', '/admin/bookings', $admin);
        $this->assertSame('Mixage & Mastering', $this->responseJson()[0]['service']['label']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminRoutes(): iterable
    {
        yield 'liste' => ['GET', '/admin/services'];
        yield 'création' => ['POST', '/admin/services'];
        yield 'modification' => ['PATCH', '/admin/services/4a0e1b8c-1f63-4a8e-9d43-6c0a4d0f6d11'];
        yield 'suppression' => ['DELETE', '/admin/services/4a0e1b8c-1f63-4a8e-9d43-6c0a4d0f6d11'];
    }

    #[DataProvider('adminRoutes')]
    public function testAnonymousGets401(string $method, string $uri): void
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => self::FRONT], content: '{"name": "X"}');

        $this->assertResponseStatusCodeSame(401);
    }

    #[DataProvider('adminRoutes')]
    public function testCustomerGets403(string $method, string $uri): void
    {
        $this->write($method, $uri, $this->createUser('client@test.com'), ['name' => 'X']);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testWriteFromAForeignOriginIsRefused(): void
    {
        $this->client->request('POST', '/admin/services', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($this->createAdmin()),
            'HTTP_ORIGIN' => 'https://evil.example',
        ], content: json_encode(['name' => 'Piège'], JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(['message' => 'Origine de la requête non autorisée.'], $this->responseJson());
    }

    /**
     * Appel comme le ferait le front admin : JWT + en-tête Origin du front (anti-CSRF).
     *
     * @param array<string, mixed>|null $body
     */
    private function write(string $method, string $uri, User $as, ?array $body = null): void
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($as),
            'HTTP_ORIGIN' => self::FRONT,
        ], content: null === $body ? null : json_encode($body, JSON_THROW_ON_ERROR));
    }
}
