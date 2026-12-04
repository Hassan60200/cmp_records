<?php

namespace App\Tests\Functionnal;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\Subject;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

/**
 * Formulaire de contact (POST /api/contact, public) et messages côté admin (GET / PATCH /admin/messages).
 */
final class ContactApiTest extends ApiTestCase
{
    /** Corps envoyé par la page contact du front */
    private const PAYLOAD = [
        'name' => 'John Doe',
        'email' => 'John.Doe@Test.com',
        'phone' => '06 12 34 56 78',
        'subject' => 'booking',
        'message' => "Bonjour,\nje voudrais réserver une séance.",
    ];

    // --- POST /api/contact ---

    public function testAnonymousCanSendAMessage(): void
    {
        $this->api('POST', '/api/contact', body: self::PAYLOAD);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('Votre message a bien été envoyé.', $this->responseJson()['message']);

        $messages = $this->repository()->findAllNewestFirst();
        $this->assertCount(1, $messages);
        $this->assertSame('john.doe@test.com', $messages[0]->getEmail());
        $this->assertSame('06 12 34 56 78', $messages[0]->getPhone());
        $this->assertSame("Bonjour,\nje voudrais réserver une séance.", $messages[0]->getMessage());
        $this->assertFalse($messages[0]->isRead());
    }

    public function testPhoneIsOptional(): void
    {
        $payload = self::PAYLOAD;
        unset($payload['phone']);
        $this->api('POST', '/api/contact', body: $payload);
        $this->assertResponseStatusCodeSame(201);

        // Le front envoie "" quand le champ est laissé vide
        $this->api('POST', '/api/contact', body: ['phone' => ''] + self::PAYLOAD);
        $this->assertResponseStatusCodeSame(201);

        foreach ($this->repository()->findAllNewestFirst() as $message) {
            $this->assertNull($message->getPhone());
        }
    }

    public function testNewMessageNotifiesTheStudioByEmail(): void
    {
        $this->api('POST', '/api/contact', body: self::PAYLOAD);

        $this->assertResponseStatusCodeSame(201);
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', static::getContainer()->getParameter('app.contact_email'));
        $this->assertEmailAddressContains($email, 'Reply-To', 'john.doe@test.com');
        $this->assertEmailHeaderSame($email, 'Subject', 'Nouveau message de contact : booking');
        $this->assertEmailHtmlBodyContains($email, 'John Doe');
        $this->assertEmailHtmlBodyContains($email, 'je voudrais réserver une séance.');
    }

    public function testMessageIsEscapedInTheNotification(): void
    {
        $this->api('POST', '/api/contact', body: ['message' => '<script>alert(1)</script>'] + self::PAYLOAD);

        $this->assertResponseStatusCodeSame(201);
        $this->assertEmailHtmlBodyNotContains($this->getMailerMessage(), '<script>');
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'e-mail invalide' => [['email' => 'pas-un-email'] + self::PAYLOAD];
        yield 'nom vide' => [['name' => '   '] + self::PAYLOAD];
        yield 'sujet vide' => [['subject' => ''] + self::PAYLOAD];
        yield 'message vide' => [['message' => ''] + self::PAYLOAD];
        yield 'message trop long' => [['message' => str_repeat('a', 5001)] + self::PAYLOAD];
        yield 'téléphone invalide' => [['phone' => 'abc'] + self::PAYLOAD];
        yield 'téléphone pas une chaîne' => [['phone' => 612345678] + self::PAYLOAD];
        yield 'champ manquant' => [array_diff_key(self::PAYLOAD, ['message' => true])];
        yield 'champ pas une chaîne' => [['name' => ['John']] + self::PAYLOAD];
        yield 'pas un objet JSON' => ['"bonjour"'];
    }

    #[DataProvider('invalidPayloads')]
    public function testInvalidPayloadIsRefused(mixed $payload): void
    {
        if (\is_string($payload)) {
            $this->client->request('POST', '/api/contact', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);
        } else {
            $this->api('POST', '/api/contact', body: $payload);
        }

        $this->assertResponseStatusCodeSame(400);
        $json = $this->responseJson();
        $this->assertIsString($json['message']);
        // Clé lue par la page contact du front
        $this->assertSame($json['message'], $json['error']);
        $this->assertSame([], $this->repository()->findAllNewestFirst());
        $this->assertEmailCount(0);
    }

    // --- GET /admin/messages ---

    public function testAnonymousCannotListMessages(): void
    {
        $this->api('GET', '/admin/messages');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCustomerCannotListMessages(): void
    {
        $this->api('GET', '/admin/messages', $this->createUser('client@test.com'));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminListsMessagesNewestFirst(): void
    {
        $old = $this->createMessage('Ancien', '2030-01-01 09:00');
        $recent = $this->createMessage('Récent', '2030-01-03 09:00');
        $middle = $this->createMessage('Milieu', '2030-01-02 09:00');
        $recent->markAsRead();
        $this->repository()->save($recent);

        $this->api('GET', '/admin/messages', $this->createAdmin());

        $this->assertResponseIsSuccessful();
        $json = $this->responseJson();
        $this->assertSame(
            [$recent->getId()->toRfc4122(), $middle->getId()->toRfc4122(), $old->getId()->toRfc4122()],
            array_column($json, 'id'),
        );
        $this->assertSame([
            'id' => $recent->getId()->toRfc4122(),
            'name' => 'Récent',
            'email' => 'expediteur@test.com',
            'phone' => null,
            'subject' => 'pricing',
            'message' => 'Bonjour',
            'read' => true,
            'createdAt' => '2030-01-03 09:00:00',
        ], $json[0]);
        $this->assertFalse($json[1]['read']);
    }

    // --- PATCH /admin/messages/{id} ---

    public function testAdminMarksAMessageReadThenUnread(): void
    {
        $admin = $this->createAdmin();
        $id = $this->createMessage('John', '2030-01-01 09:00')->getId()->toRfc4122();

        $this->api('PATCH', '/admin/messages/'.$id, $admin, ['read' => true]);
        $this->assertResponseIsSuccessful();
        $this->assertSame($id, $this->responseJson()['id']);
        $this->assertTrue($this->responseJson()['read']);
        $this->assertTrue($this->reload($id)->isRead());

        $this->api('PATCH', '/admin/messages/'.$id, $admin, ['read' => false]);
        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->responseJson()['read']);
        $this->assertFalse($this->reload($id)->isRead());
    }

    public function testAnonymousCannotUpdateAMessage(): void
    {
        $id = $this->createMessage('John', '2030-01-01 09:00')->getId()->toRfc4122();

        $this->api('PATCH', '/admin/messages/'.$id, body: ['read' => true]);

        $this->assertResponseStatusCodeSame(401);
        $this->assertFalse($this->reload($id)->isRead());
    }

    public function testCustomerCannotUpdateAMessage(): void
    {
        $id = $this->createMessage('John', '2030-01-01 09:00')->getId()->toRfc4122();

        $this->api('PATCH', '/admin/messages/'.$id, $this->createUser('client@test.com'), ['read' => true]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertFalse($this->reload($id)->isRead());
    }

    public function testUnknownMessageIsNotFound(): void
    {
        $admin = $this->createAdmin();

        $this->api('PATCH', '/admin/messages/'.Uuid::v4()->toRfc4122(), $admin, ['read' => true]);
        $this->assertResponseStatusCodeSame(404);

        $this->api('PATCH', '/admin/messages/pas-un-uuid', $admin, ['read' => true]);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testInvalidUpdateBodyIsRefused(): void
    {
        $admin = $this->createAdmin();
        $id = $this->createMessage('John', '2030-01-01 09:00')->getId()->toRfc4122();

        foreach ([[], ['read' => 'yes'], ['read' => 1], ['lu' => true]] as $body) {
            $this->api('PATCH', '/admin/messages/'.$id, $admin, $body);
            $this->assertResponseStatusCodeSame(400);
        }
        $this->assertFalse($this->reload($id)->isRead());
    }

    private function createMessage(string $name, string $receivedAt): ContactMessage
    {
        $message = ContactMessage::receive(
            SenderName::fromString($name),
            SenderEmail::fromString('expediteur@test.com'),
            null,
            Subject::fromString('pricing'),
            MessageBody::fromString('Bonjour'),
            new \DateTimeImmutable($receivedAt),
        );
        $this->repository()->save($message);

        return $message;
    }

    private function reload(string $id): ContactMessage
    {
        $this->em->clear();

        return $this->repository()->findById(Uuid::fromString($id)) ?? throw new \LogicException('Message introuvable');
    }

    private function repository(): ContactMessageRepositoryInterface
    {
        return static::getContainer()->get(ContactMessageRepositoryInterface::class);
    }
}
