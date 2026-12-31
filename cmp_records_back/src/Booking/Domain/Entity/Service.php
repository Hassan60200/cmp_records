<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\ValueObject\HexColor;
use App\Booking\Domain\ValueObject\MinimumDuration;
use App\Booking\Domain\ValueObject\Money;
use App\Booking\Domain\ValueObject\ServiceSlug;
use App\Booking\Domain\ValueObject\TimeSlot;
use Symfony\Component\Uid\Uuid;

/**
 * Prestation réservable du studio (Enregistrement, Mixage & Mastering, Production…).
 *
 * - $slug : identifiant lisible et stable, jamais modifié après la création.
 * - $hourlyPriceCents : prix horaire TTC en centimes ; **null = sans tarif (« à définir »)**, distinct de 0
 *   (gratuit, vrai prix). Un service sans tarif reste réservable : la réservation garde alors un prix figé null.
 * - $minDurationMinutes : durée minimale d'une séance (multiple de 30).
 * - $active : un service inactif n'est plus proposé ni réservable, mais reste affiché dans les réservations
 *   existantes et les statistiques. On désactive plutôt que de supprimer dès qu'une réservation y est rattachée.
 * - $displayOrder : ordre d'affichage (croissant).
 * - $color : couleur d'affichage (HexColor, "#RRGGBB" en majuscules) ; HexColor::DEFAULT si non précisée à la création.
 *
 * Changer le prix ne modifie jamais les réservations existantes (prix figé à la réservation).
 *
 * Pas "final" : proxies Doctrine (PHP < 8.4).
 */
class Service
{
    public const NAME_MAX_LENGTH = 100;
    public const DESCRIPTION_MAX_LENGTH = 1000;
    /** Garde-fou contre une faute de frappe (centimes saisis comme des euros…) : 10 000,00 € de l'heure. */
    public const MAX_HOURLY_PRICE_CENTS = 1_000_000;
    public const MAX_DISPLAY_ORDER = 9999;

    private ?int $hourlyPriceCents;
    private int $minDurationMinutes;
    private string $color;
    private ?\DateTimeImmutable $updatedAt = null;

    private function __construct(
        private readonly Uuid $id,
        private readonly string $slug,
        private string $name,
        private string $description,
        ?Money $hourlyPrice,
        MinimumDuration $minimumDuration,
        private bool $active,
        private int $displayOrder,
        HexColor $color,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->hourlyPriceCents = $hourlyPrice?->cents();
        $this->minDurationMinutes = $minimumDuration->minutes();
        $this->color = $color->toString();
    }

    /**
     * @throws InvalidServiceException si le nom, la description, le prix ou l'ordre sont invalides
     */
    public static function create(
        ServiceSlug $slug,
        string $name,
        string $description,
        ?Money $hourlyPrice,
        MinimumDuration $minimumDuration,
        int $displayOrder,
        bool $active = true,
        ?HexColor $color = null,
    ): self {
        return new self(
            Uuid::v4(),
            $slug->toString(),
            self::validName($name),
            self::validDescription($description),
            self::validHourlyPrice($hourlyPrice),
            $minimumDuration,
            $active,
            self::validDisplayOrder($displayOrder),
            $color ?? HexColor::default(),
            new \DateTimeImmutable(),
        );
    }

    public function rename(string $name): void
    {
        $this->name = self::validName($name);
        $this->touch();
    }

    public function describe(string $description): void
    {
        $this->description = self::validDescription($description);
        $this->touch();
    }

    /**
     * Nouveau prix horaire (null = sans tarif). Les réservations déjà faites gardent leur prix figé.
     */
    public function changeHourlyPrice(?Money $hourlyPrice): void
    {
        $this->hourlyPriceCents = self::validHourlyPrice($hourlyPrice)?->cents();
        $this->touch();
    }

    public function changeMinimumDuration(MinimumDuration $minimumDuration): void
    {
        $this->minDurationMinutes = $minimumDuration->minutes();
        $this->touch();
    }

    public function moveTo(int $displayOrder): void
    {
        $this->displayOrder = self::validDisplayOrder($displayOrder);
        $this->touch();
    }

    public function recolor(HexColor $color): void
    {
        $this->color = $color->toString();
        $this->touch();
    }

    public function activate(): void
    {
        $this->active = true;
        $this->touch();
    }

    public function deactivate(): void
    {
        $this->active = false;
        $this->touch();
    }

    /**
     * Le service accepte-t-il une séance sur ce créneau ? (actif, durée ≥ durée minimale)
     *
     * @throws ServiceNotBookableException service désactivé ou séance trop courte
     */
    public function assertBookableFor(TimeSlot $slot): void
    {
        if (!$this->active) {
            throw ServiceNotBookableException::inactive($this->name);
        }

        $minimum = $this->getMinimumDuration();
        if (!$minimum->allows($slot->durationMinutes())) {
            throw ServiceNotBookableException::tooShort($this->name, $minimum, $slot->durationMinutes());
        }
    }

    /**
     * Prix d'une séance sur ce créneau (prix horaire × durée, arrondi au centime demi vers le haut, voir Money::prorate) ;
     * null si le service est sans tarif.
     */
    public function priceFor(TimeSlot $slot): ?Money
    {
        return $this->getHourlyPrice()?->prorate($slot->durationMinutes());
    }

    public function getId(): Uuid { return $this->id; }
    public function getSlug(): ServiceSlug { return ServiceSlug::fromString($this->slug); }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getHourlyPrice(): ?Money { return null === $this->hourlyPriceCents ? null : Money::fromCents($this->hourlyPriceCents); }
    public function getMinimumDuration(): MinimumDuration { return MinimumDuration::ofMinutes($this->minDurationMinutes); }
    public function isActive(): bool { return $this->active; }
    public function isPriced(): bool { return null !== $this->hourlyPriceCents; }
    public function getDisplayOrder(): int { return $this->displayOrder; }
    public function getColor(): HexColor { return HexColor::fromString($this->color); }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    private static function validName(string $name): string
    {
        $name = trim($name);
        if ('' === $name) {
            throw new InvalidServiceException('Le nom du service est obligatoire.');
        }
        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidServiceException(sprintf('Le nom du service ne peut pas dépasser %d caractères.', self::NAME_MAX_LENGTH));
        }

        return $name;
    }

    private static function validDescription(string $description): string
    {
        $description = trim($description);
        if (mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            throw new InvalidServiceException(sprintf('La description ne peut pas dépasser %d caractères.', self::DESCRIPTION_MAX_LENGTH));
        }

        return $description;
    }

    private static function validHourlyPrice(?Money $hourlyPrice): ?Money
    {
        if (null !== $hourlyPrice && $hourlyPrice->cents() > self::MAX_HOURLY_PRICE_CENTS) {
            throw new InvalidServiceException(sprintf(
                'Le prix horaire ne peut pas dépasser %s.',
                Money::fromCents(self::MAX_HOURLY_PRICE_CENTS)->format(),
            ));
        }

        return $hourlyPrice;
    }

    private static function validDisplayOrder(int $displayOrder): int
    {
        if ($displayOrder < 0 || $displayOrder > self::MAX_DISPLAY_ORDER) {
            throw new InvalidServiceException(sprintf('L\'ordre d\'affichage doit être compris entre 0 et %d.', self::MAX_DISPLAY_ORDER));
        }

        return $displayOrder;
    }
}
