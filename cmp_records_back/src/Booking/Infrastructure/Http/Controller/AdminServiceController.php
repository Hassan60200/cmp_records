<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\CreateService\CreateServiceCommand;
use App\Booking\Application\Command\CreateService\CreateServiceHandler;
use App\Booking\Application\Command\RemoveService\RemoveServiceCommand;
use App\Booking\Application\Command\RemoveService\RemoveServiceHandler;
use App\Booking\Application\Command\RemoveService\ServiceRemoval;
use App\Booking\Application\Command\UpdateService\UpdateServiceCommand;
use App\Booking\Application\Command\UpdateService\UpdateServiceHandler;
use App\Booking\Application\Query\ListServices\ListServicesHandler;
use App\Booking\Application\Query\ListServices\ListServicesQuery;
use App\Booking\Application\ReadModel\ServiceView;
use App\Booking\Domain\Exception\ServiceSlugAlreadyUsedException;
use App\Booking\Domain\ValueObject\ServiceSlug;
use App\Booking\Infrastructure\Http\ServiceJson;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Administration des services (ROLE_ADMIN ; écritures soumises au contrôle d'Origin). Prix en centimes TTC
 * (entier, null = sans tarif). Erreurs : 400 {"message"} (saisie invalide), 404 (id inconnu ou non UUID),
 * 409 (slug déjà utilisé), traduites par BookingExceptionSubscriber.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminServiceController extends AbstractController
{
    private const UPDATABLE_FIELDS = ['slug', 'name', 'description', 'hourlyPriceCents', 'minDurationMinutes', 'active', 'displayOrder', 'color'];

    #[Route('/admin/services', name: 'admin_services', methods: ['GET'])]
    public function list(ListServicesHandler $listServices): JsonResponse
    {
        return new JsonResponse(array_map(
            static fn (ServiceView $s): array => ServiceJson::admin($s),
            $listServices(new ListServicesQuery()),
        ));
    }

    /**
     * Corps : {"name", "slug"?, "description"?, "hourlyPriceCents"?: entier|null, "minDurationMinutes"?: 30,
     * "displayOrder"?, "active"?: true, "color"?: "#RRGGBB"}. Sans slug, il est déduit du nom ("Mixage & Mastering" →
     * "mixage-mastering") ; sans couleur, HexColor::DEFAULT.
     */
    #[Route('/admin/services', name: 'admin_service_create', methods: ['POST'])]
    public function create(Request $request, CreateServiceHandler $createService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || array_is_list($data) && [] !== $data) {
            return self::badRequest('Corps JSON invalide.');
        }
        if (!\is_string($data['name'] ?? null)) {
            return self::badRequest('Le champ "name" est obligatoire.');
        }
        if (null !== ($error = self::typeError($data))) {
            return self::badRequest($error);
        }

        $slug = $data['slug'] ?? self::slugFromName($data['name']);
        if ('' === $slug) {
            return self::badRequest('Impossible de déduire un slug de ce nom : indiquez le champ "slug".');
        }

        try {
            $service = $createService(new CreateServiceCommand(
                slug: $slug,
                name: $data['name'],
                description: $data['description'] ?? '',
                hourlyPriceCents: $data['hourlyPriceCents'] ?? null,
                minDurationMinutes: $data['minDurationMinutes'] ?? 30,
                displayOrder: $data['displayOrder'] ?? null,
                active: $data['active'] ?? true,
                color: $data['color'] ?? null,
            ));
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées avec le même slug : la contrainte unique tranche
            throw new ServiceSlugAlreadyUsedException($slug);
        }

        return new JsonResponse(ServiceJson::admin($service), Response::HTTP_CREATED);
    }

    /**
     * Modification partielle : "name", "description", "hourlyPriceCents" (entier ou null), "minDurationMinutes",
     * "active", "displayOrder", "color" ("#RRGGBB", casse indifférente, renvoyée en majuscules). Le slug ne change pas
     * (400 s'il est envoyé différent).
     */
    #[Route('/admin/services/{id}', name: 'admin_service_update', methods: ['PATCH'])]
    public function update(string $id, Request $request, UpdateServiceHandler $updateService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || array_is_list($data)) {
            return self::badRequest('Corps JSON invalide : attendu un objet avec les champs à modifier.');
        }
        foreach (array_keys($data) as $field) {
            if (!\in_array($field, self::UPDATABLE_FIELDS, true)) {
                return self::badRequest(sprintf('Champ inconnu : "%s".', $field));
            }
        }
        if (null !== ($error = self::typeError($data))) {
            return self::badRequest($error);
        }

        return new JsonResponse(ServiceJson::admin($updateService(new UpdateServiceCommand(
            id: $id,
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            hourlyPriceProvided: \array_key_exists('hourlyPriceCents', $data),
            hourlyPriceCents: $data['hourlyPriceCents'] ?? null,
            minDurationMinutes: $data['minDurationMinutes'] ?? null,
            active: $data['active'] ?? null,
            displayOrder: $data['displayOrder'] ?? null,
            slug: $data['slug'] ?? null,
            color: $data['color'] ?? null,
        ))));
    }

    /**
     * Supprime un service jamais réservé ; sinon le désactive (il reste dans les réservations et les statistiques).
     * 200 {"outcome": "deleted"} ou {"outcome": "deactivated", "service": {...}}.
     */
    #[Route('/admin/services/{id}', name: 'admin_service_delete', methods: ['DELETE'])]
    public function delete(string $id, RemoveServiceHandler $removeService): JsonResponse
    {
        $removal = $removeService(new RemoveServiceCommand($id));

        if (ServiceRemoval::DELETED === $removal->outcome) {
            return new JsonResponse(['outcome' => ServiceRemoval::DELETED, 'message' => 'Service supprimé.']);
        }

        return new JsonResponse([
            'outcome' => ServiceRemoval::DEACTIVATED,
            'message' => 'Des réservations sont rattachées à ce service : il a été désactivé au lieu d\'être supprimé.',
            'service' => null === $removal->service ? null : ServiceJson::admin($removal->service),
        ]);
    }

    /**
     * Types attendus des champs présents (les valeurs sont validées par le domaine).
     *
     * @param array<string, mixed> $data
     */
    private static function typeError(array $data): ?string
    {
        foreach (['slug', 'name', 'description', 'color'] as $field) {
            if (\array_key_exists($field, $data) && !\is_string($data[$field])) {
                return sprintf('Le champ "%s" doit être une chaîne de caractères.', $field);
            }
        }
        if (\array_key_exists('hourlyPriceCents', $data)) {
            if (null !== $data['hourlyPriceCents'] && !\is_int($data['hourlyPriceCents'])) {
                return 'Le champ "hourlyPriceCents" doit être un nombre entier de centimes TTC (ex. 4500 pour 45,00 €), ou null pour un service sans tarif.';
            }
            if (\is_int($data['hourlyPriceCents']) && $data['hourlyPriceCents'] < 0) {
                return 'Le prix horaire ne peut pas être négatif.';
            }
        }
        foreach (['minDurationMinutes', 'displayOrder'] as $field) {
            if (\array_key_exists($field, $data) && !\is_int($data[$field])) {
                return sprintf('Le champ "%s" doit être un nombre entier.', $field);
            }
        }
        if (\array_key_exists('active', $data) && !\is_bool($data['active'])) {
            return 'Le champ "active" doit être un booléen.';
        }

        return null;
    }

    private static function slugFromName(string $name): string
    {
        $slug = (new AsciiSlugger('fr'))->slug($name)->lower()->toString();

        return trim(substr($slug, 0, ServiceSlug::MAX_LENGTH), '-');
    }

    private static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
