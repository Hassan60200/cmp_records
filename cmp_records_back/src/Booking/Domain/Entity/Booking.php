<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Enum\BookingOrigin;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingAlreadyStartedException;
use App\Booking\Domain\Exception\BookingNotAwaitingPaymentException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ReminderAlreadySentException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\InternalNote;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\StudioWallClock;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use Symfony\Component\Uid\Uuid;

/**
 * Réservation d'un créneau du studio.
 *
 * - $id : identité de l'agrégat (UUID v4).
 * - $number : numéro de réservation lisible (« réservation #42 »), attribué par la base à
 *   l'enregistrement. C'est lui que l'API expose sous la clé "id" pour rester compatible avec le front.
 * - $status : cycle de vie (voir BookingStatus). Une annulation ne supprime jamais la réservation :
 *   elle passe à CANCELLED, avec sa date d'annulation, et libère le créneau.
 * - $serviceId : service réservé (agrégat Service, référencé par son id, sans association Doctrine).
 * - $priceCents / $hourlyPriceCents : prix **figé** au moment de la réservation (prix horaire du service × durée,
 *   et le prix horaire appliqué) ; null si le service était sans tarif. Un changement de prix du service ne
 *   modifie jamais une réservation existante.
 * - Acompte : si la politique d'acompte en demande un pour ce prix (DepositPolicy), la réservation naît PENDING
 *   (créneau bloqué) et devient CONFIRMED au paiement (confirmPayment) ou CANCELLED si le délai de paiement
 *   expire (expireUnpaid). Sinon (service sans tarif, acompte trop faible) elle est CONFIRMED d'emblée.
 * - $origin : réservée sur le site (create) ou saisie par le studio (recordByStudio : CONFIRMED d'emblée, jamais
 *   de paiement en ligne, acompte éventuel à régler au studio).
 * - $internalNote : note interne du studio (annotate), jamais visible par le client.
 *
 * Pas "final" : Doctrine (PHP < 8.4) génère un proxy par entité, ce qui est impossible sur une classe finale.
 */
class Booking
{
    /** Le client peut annuler lui-même jusqu'à 48 h avant le début de la séance. */
    public const CUSTOMER_CANCELLATION_NOTICE_HOURS = 48;

    private ?int $number = null;
    private string $totalTime;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt = null;
    /** Date d'envoi du rappel de la veille ; null tant qu'il n'est pas parti. */
    private ?\DateTimeImmutable $reminderSentAt = null;
    private BookingStatus $status;
    /** Date d'annulation ; null tant que la réservation n'est pas annulée. */
    private ?\DateTimeImmutable $cancelledAt = null;
    private readonly Uuid $serviceId;
    /** Prix horaire TTC appliqué (centimes), figé ; null si le service était sans tarif. */
    private readonly ?int $hourlyPriceCents;
    /** Prix TTC de la séance (centimes), figé ; null si le service était sans tarif. */
    private readonly ?int $priceCents;
    /** Origine : site (client) ou saisie par le studio. */
    private readonly BookingOrigin $origin;
    /** Note interne du studio (InternalNote, 1 à 1000 caractères) ; null si aucune. Jamais exposée au client. */
    private ?string $internalNote = null;

    private function __construct(
        private readonly Uuid $id,
        private readonly UserId $userId,
        private TimeSlot $slot,
        Service $service,
        BookingStatus $status,
        BookingOrigin $origin = BookingOrigin::WEBSITE,
    ) {
        $this->origin = $origin;
        $this->serviceId = $service->getId();
        $this->hourlyPriceCents = $service->getHourlyPrice()?->cents();
        $this->priceCents = $service->priceFor($slot)?->cents();
        $this->status = $status;
        $this->totalTime = $slot->totalTime();
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Le prix de la séance est figé ici, à partir du prix horaire actuel du service.
     *
     * $depositPolicy : politique d'acompte en ligne. Si elle demande un acompte pour le prix figé, la réservation
     * est PENDING (en attente de paiement, créneau bloqué) ; sinon, ou sans politique (null : aucun paiement en
     * ligne), elle est CONFIRMED d'emblée.
     *
     * @throws InvalidBookingException si le créneau est passé
     * @throws ServiceNotBookableException si le service est désactivé ou la séance plus courte que sa durée minimale
     */
    public static function create(
        UserId $userId,
        TimeSlot $slot,
        Service $service,
        ?DepositPolicy $depositPolicy = null,
    ): self {
        if ($slot->isPast()) {
            throw new InvalidBookingException('Cannot book a slot in the past.');
        }
        $service->assertBookableFor($slot);

        $depositRequired = null !== $depositPolicy && null !== $depositPolicy->depositFor($service->priceFor($slot));

        return new self(
            Uuid::v4(),
            $userId,
            $slot,
            $service,
            $depositRequired ? BookingStatus::PENDING : BookingStatus::CONFIRMED,
        );
    }

    /**
     * Saisie manuelle par le studio (téléphone, comptoir…) pour un client existant : CONFIRMED d'emblée, sans
     * paiement en ligne ; le prix est figé comme sur le site et l'acompte éventuel (même calcul que DepositPolicy)
     * est à régler au studio. Mêmes contrôles que create() : créneau passé, service désactivé, durée minimale.
     * Les horaires, fermetures et le chevauchement sont contrôlés par le cas d'usage (BookableSlotPolicy, verrou).
     *
     * @throws InvalidBookingException si le créneau est passé
     * @throws ServiceNotBookableException si le service est désactivé ou la séance plus courte que sa durée minimale
     */
    public static function recordByStudio(UserId $userId, TimeSlot $slot, Service $service): self
    {
        if ($slot->isPast()) {
            throw new InvalidBookingException('Impossible d\'enregistrer une réservation sur un créneau passé.');
        }
        $service->assertBookableFor($slot);

        return new self(Uuid::v4(), $userId, $slot, $service, BookingStatus::CONFIRMED, BookingOrigin::ADMIN);
    }

    public function getId(): Uuid { return $this->id; }
    public function getNumber(): ?int { return $this->number; }
    public function getUserId(): UserId { return $this->userId; }
    public function getSlot(): TimeSlot { return $this->slot; }
    public function getServiceId(): Uuid { return $this->serviceId; }
    /** Prix figé de la séance ; null si le service était sans tarif au moment de la réservation. */
    public function getPrice(): ?Money { return null === $this->priceCents ? null : Money::fromCents($this->priceCents); }
    /** Prix horaire figé ; null si le service était sans tarif au moment de la réservation. */
    public function getHourlyPrice(): ?Money { return null === $this->hourlyPriceCents ? null : Money::fromCents($this->hourlyPriceCents); }
    public function getTotalTime(): string { return $this->totalTime; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getReminderSentAt(): ?\DateTimeImmutable { return $this->reminderSentAt; }
    public function getStatus(): BookingStatus { return $this->status; }
    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function getOrigin(): BookingOrigin { return $this->origin; }
    public function getInternalNote(): ?InternalNote { return null === $this->internalNote ? null : InternalNote::fromString($this->internalNote); }

    /** Saisie par le studio : l'acompte éventuel est à régler au studio, jamais en ligne. */
    public function isRecordedByStudio(): bool
    {
        return BookingOrigin::ADMIN === $this->origin;
    }

    /**
     * Pose, remplace ou efface (null) la note interne du studio. Possible quel que soit le statut (annulée comprise).
     * La date de modification n'est volontairement pas changée : updatedAt est visible du client, qui ne doit
     * pas pouvoir déduire l'existence d'une note. La validation (longueur, vide = effacement) est portée par InternalNote.
     */
    public function annotate(?InternalNote $note): void
    {
        $this->internalNote = $note?->toString();
    }

    public function isCancelled(): bool
    {
        return BookingStatus::CANCELLED === $this->status;
    }

    /** En attente du paiement de l'acompte (créneau bloqué, pas encore confirmée). */
    public function isAwaitingPayment(): bool
    {
        return BookingStatus::PENDING === $this->status;
    }

    /**
     * Acompte payé : la réservation en attente devient ferme.
     *
     * @throws BookingNotAwaitingPaymentException si elle n'est pas en attente de paiement (confirmée ou annulée)
     */
    public function confirmPayment(\DateTimeImmutable $at): void
    {
        if (!$this->isAwaitingPayment()) {
            throw new BookingNotAwaitingPaymentException();
        }

        $this->status = BookingStatus::CONFIRMED;
        $this->updatedAt = $at;
    }

    /**
     * Délai de paiement dépassé (ou paiement impossible) : la réservation en attente est annulée et libère son créneau.
     *
     * @throws BookingNotAwaitingPaymentException si elle n'est pas en attente de paiement
     */
    public function expireUnpaid(\DateTimeImmutable $at): void
    {
        if (!$this->isAwaitingPayment()) {
            throw new BookingNotAwaitingPaymentException();
        }

        $this->cancel($at);
    }

    /**
     * Annulation par le client : possible tant que la séance commence dans 48 h ou plus.
     * Une séance déjà commencée ou passée n'est donc plus annulable par le client.
     *
     * @throws BookingAlreadyCancelledException si la réservation est déjà annulée
     * @throws CancellationDeadlinePassedException à moins de 48 h du début de la séance
     */
    public function cancelByCustomer(\DateTimeImmutable $now): void
    {
        $this->assertNotCancelled();

        $deadline = $this->slot->getStartAt()->modify(sprintf('-%d hours', self::CUSTOMER_CANCELLATION_NOTICE_HOURS));
        if ($now > $deadline) {
            throw new CancellationDeadlinePassedException(self::CUSTOMER_CANCELLATION_NOTICE_HOURS);
        }

        $this->cancel($now);
    }

    /**
     * Annulation par le studio : possible à tout moment (même pour une séance passée), sauf si déjà annulée.
     *
     * @throws BookingAlreadyCancelledException si la réservation est déjà annulée
     */
    public function cancelByAdmin(?\DateTimeImmutable $now = null): void
    {
        $this->assertNotCancelled();

        $this->cancel($now ?? new \DateTimeImmutable());
    }

    /**
     * Annulation parce que le client a supprimé son compte : toutes ses séances **à venir** sont annulées,
     * y compris à moins de 48 h du début. Ce n'est pas une exception à la règle de cancelByCustomer
     * (qui protège le planning du studio contre les désistements tardifs) mais un autre motif : le client
     * exerce son droit à l'effacement, et une réservation ne peut pas rester active sans client joignable.
     * Une séance commencée ou passée n'est pas annulée : elle reste dans l'historique (anonymisée).
     *
     * @param \DateTimeImmutable $now heure courante du studio (heure murale Europe/Paris)
     *
     * @throws BookingAlreadyCancelledException si la réservation est déjà annulée
     * @throws BookingAlreadyStartedException si la séance a commencé ou est passée
     */
    public function cancelBecauseAccountDeleted(\DateTimeImmutable $now): void
    {
        $this->assertNotCancelled();
        if (!$this->isUpcoming($now)) {
            throw new BookingAlreadyStartedException();
        }

        $this->cancel($now);
    }

    /**
     * Vrai si la séance n'a pas encore commencé. Comparaison en heures murales du studio (StudioWallClock) :
     * le début est stocké sans fuseau, $now doit être l'heure courante du studio (Europe/Paris).
     */
    public function isUpcoming(\DateTimeImmutable $now): bool
    {
        return StudioWallClock::normalize($this->slot->getStartAt()) > StudioWallClock::normalize($now);
    }

    public function isReminderSent(): bool
    {
        return null !== $this->reminderSentAt;
    }

    /**
     * Enregistre l'envoi du rappel de la veille. Un rappel n'est envoyé qu'une fois par réservation.
     *
     * @throws ReminderAlreadySentException si le rappel a déjà été envoyé
     */
    public function markReminderSent(\DateTimeImmutable $at): void
    {
        if ($this->isReminderSent()) {
            throw new ReminderAlreadySentException();
        }

        $this->reminderSentAt = $at;
    }

    public function belongsTo(UserId $userId): bool
    {
        return $this->userId->equals($userId);
    }

    private function assertNotCancelled(): void
    {
        if ($this->isCancelled()) {
            throw new BookingAlreadyCancelledException();
        }
    }

    private function cancel(\DateTimeImmutable $at): void
    {
        $this->status = BookingStatus::CANCELLED;
        $this->cancelledAt = $at;
        $this->updatedAt = $at;
    }
}
