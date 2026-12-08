<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidMoneyException;

/**
 * Montant en euros, TTC, stocké en centimes entiers (jamais de float). Immuable, jamais négatif.
 * Une seule devise aujourd'hui (EUR) : elle n'est pas stockée en base.
 */
final class Money
{
    public const CURRENCY = 'EUR';

    private function __construct(
        private readonly int $cents,
    ) {}

    /**
     * @throws InvalidMoneyException si le montant est négatif
     */
    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidMoneyException('Un montant ne peut pas être négatif.');
        }

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function currency(): string
    {
        return self::CURRENCY;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    /**
     * Prix d'une durée à partir de ce prix horaire : prix horaire × minutes / 60, arrondi au centime
     * **demi vers le haut** (0,5 centime → centime supérieur), en arithmétique entière.
     * Ex. 33,33 €/h × 30 min = 1 666,5 centimes → 16,67 € ; 10,01 €/h × 90 min = 1 501,5 → 15,02 €.
     *
     * @throws InvalidMoneyException si la durée est négative
     */
    public function prorate(int $minutes): self
    {
        if ($minutes < 0) {
            throw new InvalidMoneyException('Une durée ne peut pas être négative.');
        }

        // Montants et durées positifs : floor(x + 1/2) = intdiv(cents × minutes + 30, 60)
        return new self(intdiv($this->cents * $minutes + 30, 60));
    }

    /**
     * Affichage français : "1 234,50 €".
     */
    public function format(): string
    {
        return sprintf('%s,%02d €', number_format(intdiv($this->cents, 100), 0, ',', ' '), $this->cents % 100);
    }
}
