<?php

namespace App\Booking\Infrastructure\Http;

use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Application\ReadModel\ServiceView;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\Money;

/**
 * Forme JSON des services (remplace l'ancien ServiceCatalog codé en dur) et compatibilité avec le contrat
 * historique du front :
 * - POST /api/bookings accepte encore les anciens ids numériques 1, 2, 3 (repris de ServiceCatalog) en plus du slug ;
 * - les listes de réservations gardent "service.name" = code en majuscules ("RECORDING", ancien nom du cas de
 *   l'enum ServiceType, lu par le front) et ajoutent "service.slug" et "service.label" (nom affichable).
 * Les icônes (noms d'icônes lucide du front) sont une affaire de présentation : déduites du slug, "Music" par défaut.
 */
final class ServiceJson
{
    /** Anciens ids numériques du catalogue codé en dur → slug. Ne pas étendre : les nouveaux services n'ont que leur slug. */
    public const LEGACY_IDS = [1 => 'recording', 2 => 'mixing', 3 => 'production'];

    private const ICONS = ['recording' => 'Mic', 'mixing' => 'Headphones', 'production' => 'Music'];
    private const DEFAULT_ICON = 'Music';

    private function __construct() {}

    /**
     * Slug désigné par la valeur "service" envoyée à POST /api/bookings : slug (casse et espaces ignorés) ou ancien id numérique.
     * null si la valeur ne peut désigner aucun service (le cas d'usage refuse ensuite un slug inconnu).
     */
    public static function slugFromReference(int|string $reference): ?string
    {
        if (\is_int($reference) || ctype_digit($reference)) {
            return self::LEGACY_IDS[(int) $reference] ?? null;
        }

        $slug = strtolower(trim($reference));

        return '' === $slug ? null : $slug;
    }

    /**
     * Catalogue public (GET /api/booking/services). "id" = slug, valeur à renvoyer dans le champ "service" de POST /api/bookings.
     *
     * Acompte en ligne : "depositPercent" (BOOKING_DEPOSIT_PERCENT) et "minDepositCents" (DepositPolicy::MINIMUM_CENTS),
     * mêmes valeurs pour tous les services (répétées pour garder un tableau de services). Le front en déduit l'acompte
     * d'une séance comme DepositPolicy::depositFor : prix = intdiv(hourlyPriceCents × minutes + 30, 60) ;
     * acompte = intdiv(prix × depositPercent + 50, 100) ; demandé seulement si hourlyPriceCents n'est pas null et
     * acompte ≥ minDepositCents (sinon réservation confirmée d'emblée).
     *
     * @return array<string, mixed>
     */
    public static function public(ServiceView $service, DepositPolicy $depositPolicy): array
    {
        return [
            'id' => $service->slug,
            'slug' => $service->slug,
            'name' => $service->name,
            'icon' => self::ICONS[$service->slug] ?? self::DEFAULT_ICON,
            'description' => $service->description,
            'hourlyPriceCents' => $service->hourlyPriceCents,
            'currency' => Money::CURRENCY,
            'priced' => null !== $service->hourlyPriceCents,
            'minDurationMinutes' => $service->minDurationMinutes,
            'displayOrder' => $service->displayOrder,
            'color' => $service->color,
            'depositPercent' => $depositPolicy->percent(),
            'minDepositCents' => DepositPolicy::MINIMUM_CENTS,
        ];
    }

    /**
     * Administration (GET/POST/PATCH /admin/services).
     *
     * @return array<string, mixed>
     */
    public static function admin(ServiceView $service): array
    {
        return [
            'id' => $service->id->toRfc4122(),
            'slug' => $service->slug,
            'name' => $service->name,
            'description' => $service->description,
            'hourlyPriceCents' => $service->hourlyPriceCents,
            'currency' => Money::CURRENCY,
            'priced' => null !== $service->hourlyPriceCents,
            'minDurationMinutes' => $service->minDurationMinutes,
            'active' => $service->active,
            'displayOrder' => $service->displayOrder,
            'color' => $service->color,
            'bookingsCount' => $service->bookingsCount,
            'createdAt' => $service->createdAt->format('Y-m-d H:i:s'),
            'updatedAt' => $service->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Service d'une réservation dans les listes (profil, admin, conflits de fermeture).
     *
     * @return array{id: string, name: string, slug: string, label: string}
     */
    public static function ofBooking(BookingView $booking): array
    {
        return [
            'id' => $booking->serviceSlug,
            'name' => strtoupper($booking->serviceSlug),
            'slug' => $booking->serviceSlug,
            'label' => $booking->serviceName,
        ];
    }
}
