<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Enum\PaymentStatus;
use App\Booking\Domain\Exception\InvalidPaymentException;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\StudioWallClock;
use Symfony\Component\Uid\Uuid;

/**
 * Paiement en ligne de l'acompte d'une réservation (un seul par réservation).
 *
 * Créé PENDING avec la réservation (même transaction), puis rattaché à la session de paiement ouverte chez le
 * prestataire (attachCheckoutSession). Transitions :
 * - PENDING → PAID (markPaid, paiement confirmé par le prestataire) ou EXPIRED (expire : délai dépassé,
 *   réservation annulée avant paiement) ;
 * - EXPIRED → PAID : paiement **tardif** (encaissé alors que la réservation était déjà annulée) ; l'appelant le
 *   rembourse aussitôt ;
 * - PAID → REFUNDED (markRefunded). PAID reste l'état final si l'acompte est conservé (annulation tardive du client).
 *
 * Montant en centimes TTC, devise unique (EUR, Money::CURRENCY). Les identifiants du prestataire (session,
 * paiement, remboursement) sont des chaînes opaques pour le domaine.
 *
 * Pas "final" : proxy Doctrine.
 */
class Payment
{
    public const MAX_CHECKOUT_URL_LENGTH = 2048;

    private PaymentStatus $status;
    private ?string $checkoutSessionId = null;
    /** URL de la page de paiement du prestataire (renvoyée au client tant que le paiement est payable). */
    private ?string $checkoutUrl = null;
    private ?string $providerPaymentId = null;
    private ?string $providerRefundId = null;
    private ?\DateTimeImmutable $paidAt = null;
    private ?\DateTimeImmutable $refundedAt = null;
    private ?\DateTimeImmutable $expiredAt = null;
    private ?\DateTimeImmutable $updatedAt = null;
    private readonly int $amountCents;

    private function __construct(
        private readonly Uuid $id,
        private readonly Uuid $bookingId,
        Money $amount,
        private readonly \DateTimeImmutable $createdAt,
        private readonly \DateTimeImmutable $expiresAt,
    ) {
        $this->amountCents = $amount->cents();
        $this->status = PaymentStatus::PENDING;
    }

    /**
     * Acompte attendu pour une réservation PENDING, à payer avant $expiresAt.
     *
     * @throws InvalidPaymentException montant nul ou échéance qui n'est pas après la création
     */
    public static function requestDeposit(Uuid $bookingId, Money $amount, \DateTimeImmutable $createdAt, \DateTimeImmutable $expiresAt): self
    {
        if (0 === $amount->cents()) {
            throw new InvalidPaymentException('Un acompte ne peut pas être nul.');
        }
        if ($expiresAt <= $createdAt) {
            throw new InvalidPaymentException('L\'échéance du paiement doit être postérieure à sa création.');
        }

        return new self(Uuid::v4(), $bookingId, $amount, $createdAt, $expiresAt);
    }

    /**
     * Session de paiement ouverte chez le prestataire pour ce paiement (une seule), avec l'URL de sa page de
     * paiement. $checkoutUrl est null quand seule la session est connue (rattachement tardif par le webhook) :
     * une URL déjà enregistrée est alors conservée.
     *
     * @throws InvalidPaymentException si le paiement n'est plus en attente, a déjà une session, ou URL non https
     */
    public function attachCheckoutSession(string $sessionId, ?string $checkoutUrl = null): void
    {
        $this->assertStatus(PaymentStatus::PENDING);
        if ('' === $sessionId) {
            throw new InvalidPaymentException('Identifiant de session de paiement vide.');
        }
        if (null !== $this->checkoutSessionId && $this->checkoutSessionId !== $sessionId) {
            throw new InvalidPaymentException('Ce paiement a déjà une session de paiement.');
        }
        if (null !== $checkoutUrl && (!str_starts_with($checkoutUrl, 'https://') || \strlen($checkoutUrl) > self::MAX_CHECKOUT_URL_LENGTH)) {
            throw new InvalidPaymentException('URL de paiement invalide (https attendu, 2048 caractères au plus).');
        }

        $this->checkoutSessionId = $sessionId;
        $this->checkoutUrl = $checkoutUrl ?? $this->checkoutUrl;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Le client peut-il encore payer à l'instant $now ? Paiement en attente, session ouverte (URL connue) et
     * échéance non atteinte. Heures murales du studio, comparées sans dépendre du fuseau porté par les objets.
     */
    public function isPayableAt(\DateTimeImmutable $now): bool
    {
        return self::payable($this->status, $this->checkoutUrl, $this->expiresAt, $now);
    }

    /**
     * Même règle que isPayableAt, pour les vues de lecture qui ne chargent pas l'agrégat.
     */
    public static function payable(PaymentStatus $status, ?string $checkoutUrl, \DateTimeImmutable $expiresAt, \DateTimeImmutable $now): bool
    {
        return PaymentStatus::PENDING === $status
            && null !== $checkoutUrl
            && StudioWallClock::normalize($now) < StudioWallClock::normalize($expiresAt);
    }

    /**
     * Paiement confirmé par le prestataire. Possible depuis PENDING, ou depuis EXPIRED (paiement tardif).
     *
     * @throws InvalidPaymentException si le paiement est déjà payé ou remboursé
     */
    public function markPaid(?string $providerPaymentId, \DateTimeImmutable $at): void
    {
        if (!\in_array($this->status, [PaymentStatus::PENDING, PaymentStatus::EXPIRED], true)) {
            throw new InvalidPaymentException(sprintf('Paiement %s : impossible de le marquer payé (statut %s).', $this->id, $this->status->value));
        }

        $this->status = PaymentStatus::PAID;
        $this->providerPaymentId = $providerPaymentId;
        $this->paidAt = $at;
        $this->updatedAt = $at;
    }

    /**
     * Le paiement n'aura pas lieu (délai dépassé, réservation annulée avant paiement).
     *
     * @throws InvalidPaymentException si le paiement n'est pas en attente
     */
    public function expire(\DateTimeImmutable $at): void
    {
        $this->assertStatus(PaymentStatus::PENDING);

        $this->status = PaymentStatus::EXPIRED;
        $this->expiredAt = $at;
        $this->updatedAt = $at;
    }

    /**
     * @throws InvalidPaymentException si le paiement n'est pas encaissé (PAID)
     */
    public function markRefunded(string $providerRefundId, \DateTimeImmutable $at): void
    {
        $this->assertStatus(PaymentStatus::PAID);

        $this->status = PaymentStatus::REFUNDED;
        $this->providerRefundId = $providerRefundId;
        $this->refundedAt = $at;
        $this->updatedAt = $at;
    }

    public function isPending(): bool { return PaymentStatus::PENDING === $this->status; }
    public function isPaid(): bool { return PaymentStatus::PAID === $this->status; }
    public function isRefunded(): bool { return PaymentStatus::REFUNDED === $this->status; }
    public function isExpired(): bool { return PaymentStatus::EXPIRED === $this->status; }

    public function getId(): Uuid { return $this->id; }
    public function getBookingId(): Uuid { return $this->bookingId; }
    public function getAmount(): Money { return Money::fromCents($this->amountCents); }
    public function getStatus(): PaymentStatus { return $this->status; }
    public function getCheckoutSessionId(): ?string { return $this->checkoutSessionId; }
    public function getCheckoutUrl(): ?string { return $this->checkoutUrl; }
    public function getProviderPaymentId(): ?string { return $this->providerPaymentId; }
    public function getProviderRefundId(): ?string { return $this->providerRefundId; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function getRefundedAt(): ?\DateTimeImmutable { return $this->refundedAt; }
    public function getExpiredAt(): ?\DateTimeImmutable { return $this->expiredAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    private function assertStatus(PaymentStatus $expected): void
    {
        if ($expected !== $this->status) {
            throw new InvalidPaymentException(sprintf(
                'Paiement %s : statut %s attendu, statut actuel %s.',
                $this->id,
                $expected->value,
                $this->status->value,
            ));
        }
    }
}
