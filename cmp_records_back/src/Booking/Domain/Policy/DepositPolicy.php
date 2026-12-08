<?php

namespace App\Booking\Domain\Policy;

use App\Booking\Domain\Exception\InvalidPaymentException;
use App\Booking\Domain\ValueObject\Money;

/**
 * Acompte demandé à la réservation d'un service avec prix (paiement en ligne).
 *
 * - Montant : $percent % du prix figé de la séance, arrondi au centime **demi vers le haut**, en arithmétique
 *   entière (intdiv(prix × % + 50, 100)) : 30 % de 45,50 € = 13,65 € ; 30 % de 16,67 € = 500,1 → 5,00 €.
 * - Pas d'acompte (réservation confirmée d'emblée, comme avant) si le service est sans tarif (prix null) ou si
 *   l'acompte calculé est inférieur au minimum encaissable (MINIMUM_CENTS : 0,50 €, plancher des prestataires de
 *   paiement par carte en euros ; une séance gratuite n'a donc jamais d'acompte).
 * - Délai de paiement : $timeoutMinutes après la création ; passé ce délai, la réservation est annulée et le
 *   créneau libéré. Entre 30 min et 24 h (bornes d'expiration d'une session Stripe Checkout).
 */
final class DepositPolicy
{
    public const DEFAULT_PERCENT = 30;
    public const DEFAULT_TIMEOUT_MINUTES = 30;
    public const MINIMUM_CENTS = 50;
    public const MIN_TIMEOUT_MINUTES = 30;
    public const MAX_TIMEOUT_MINUTES = 1440;

    /**
     * @throws InvalidPaymentException si le pourcentage n'est pas entre 1 et 100 ou le délai hors de [30 min, 24 h]
     */
    public function __construct(
        private readonly int $percent = self::DEFAULT_PERCENT,
        private readonly int $timeoutMinutes = self::DEFAULT_TIMEOUT_MINUTES,
    ) {
        if ($percent < 1 || $percent > 100) {
            throw new InvalidPaymentException(sprintf('Le pourcentage d\'acompte doit être compris entre 1 et 100 (reçu : %d).', $percent));
        }
        if ($timeoutMinutes < self::MIN_TIMEOUT_MINUTES || $timeoutMinutes > self::MAX_TIMEOUT_MINUTES) {
            throw new InvalidPaymentException(sprintf(
                'Le délai de paiement doit être compris entre %d et %d minutes (reçu : %d).',
                self::MIN_TIMEOUT_MINUTES,
                self::MAX_TIMEOUT_MINUTES,
                $timeoutMinutes,
            ));
        }
    }

    public function percent(): int
    {
        return $this->percent;
    }

    public function timeoutMinutes(): int
    {
        return $this->timeoutMinutes;
    }

    /**
     * Acompte à payer pour une séance de ce prix ; null si aucun acompte n'est demandé.
     */
    public function depositFor(?Money $price): ?Money
    {
        if (null === $price) {
            return null;
        }

        $deposit = Money::fromCents(intdiv($price->cents() * $this->percent + 50, 100));

        return $deposit->cents() >= self::MINIMUM_CENTS ? $deposit : null;
    }

    /**
     * Échéance du paiement d'un acompte demandé à l'instant $now.
     */
    public function paymentDeadline(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->modify(sprintf('+%d minutes', $this->timeoutMinutes));
    }
}
