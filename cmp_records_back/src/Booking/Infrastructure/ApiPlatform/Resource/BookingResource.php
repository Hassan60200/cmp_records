<?php

namespace App\Booking\Infrastructure\ApiPlatform\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Infrastructure\ApiPlatform\State\BookingProvider;
use App\Booking\Infrastructure\ApiPlatform\State\DeleteBookingProcessor;

/**
 * Ressource API Platform « Booking » (remplace les attributs #[ApiResource] de l'ancienne entité) :
 * GET /api/bookings/{id}, GET /api/bookings, DELETE /api/bookings/{id}. {id} = numéro de réservation.
 *
 * Création : POST /api/bookings (BookingController::create). Annulation client : POST /api/bookings/{id}/cancel.
 * Liste par client : GET /api/bookings/user/{userId}. Créneaux occupés : GET /api/booking/slots.
 * Catalogue : GET /api/booking/services.
 *
 * "payment" : null sans acompte, sinon {status, amountCents, expiresAt, paidAt, refundedAt, paymentUrl}
 * (BookingPaymentOutput ; paymentUrl seulement tant que le paiement est en attente et non échu). Accès : le client
 * propriétaire ou un admin (sécurité de l'opération Get).
 */
#[ApiResource(
    shortName: 'Booking',
    operations: [
        new Get(security: "is_granted('ROLE_ADMIN') or object.userId == user.getId()"),
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        // Annulation logique par le studio (le client annule via POST /api/bookings/{id}/cancel, BookingController::cancel)
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: DeleteBookingProcessor::class),
    ],
    provider: BookingProvider::class,
    // Champs nuls renvoyés explicitement ("payment": null, "paymentUrl": null, "cancelledAt": null…) au lieu d'être
    // omis (comportement par défaut d'API Platform) : même forme que GET /api/bookings/user/{id}
    normalizationContext: ['skip_null_values' => false],
)]
final class BookingResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $uuid,
        public int $userId,
        public \DateTimeImmutable $startAt,
        public \DateTimeImmutable $endAt,
        public string $totalTime,
        /** Slug du service ("recording"…). */
        public string $service,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $updatedAt,
        /** pending | confirmed | cancelled */
        public string $status,
        public ?\DateTimeImmutable $cancelledAt,
        /** Nom actuel du service ("Enregistrement"…). */
        public string $serviceName = '',
        /** Prix figé de la séance (centimes TTC) ; null si le service était sans tarif à la réservation. */
        public ?int $priceCents = null,
        /** Acompte en ligne (null si aucun acompte n'a été demandé). */
        public ?BookingPaymentOutput $payment = null,
    ) {}

    /**
     * @param \DateTimeImmutable $now heure courante du studio (StudioClock) : décide si l'URL de paiement est encore exposée
     */
    public static function fromView(BookingView $view, \DateTimeImmutable $now): self
    {
        return new self(
            id: $view->number,
            uuid: $view->id->toRfc4122(),
            userId: $view->userId,
            startAt: $view->startAt,
            endAt: $view->endAt,
            totalTime: $view->totalTime,
            service: $view->serviceSlug,
            createdAt: $view->createdAt,
            updatedAt: $view->updatedAt,
            status: $view->status->value,
            cancelledAt: $view->cancelledAt,
            serviceName: $view->serviceName,
            priceCents: $view->priceCents,
            payment: null === $view->payment ? null : BookingPaymentOutput::fromView($view->payment, $now),
        );
    }
}
