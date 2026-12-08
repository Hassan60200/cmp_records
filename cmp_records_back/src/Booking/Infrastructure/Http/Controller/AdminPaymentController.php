<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Query\ListPayments\ListPaymentsHandler;
use App\Booking\Application\Query\ListPayments\ListPaymentsQuery;
use App\Booking\Application\ReadModel\PaymentView;
use App\Booking\Domain\Enum\PaymentStatus;
use App\Booking\Domain\ValueObject\Money;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET /admin/payments[?status=pending|paid|refunded|expired] (ROLE_ADMIN) : paiements d'acompte, les plus récents
 * d'abord, avec la réservation et le client. Statut inconnu → 400.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminPaymentController extends AbstractController
{
    private const DATETIME = 'Y-m-d H:i:s';

    #[Route('/admin/payments', name: 'admin_payments', methods: ['GET'])]
    public function __invoke(Request $request, ListPaymentsHandler $listPayments): JsonResponse
    {
        $status = null;
        $value = $request->query->all()['status'] ?? null;
        if (null !== $value && '' !== $value) {
            $status = \is_string($value) ? PaymentStatus::tryFrom($value) : null;
            if (null === $status) {
                return new JsonResponse([
                    'message' => sprintf(
                        'Statut de paiement inconnu. Valeurs possibles : %s.',
                        implode(', ', array_map(static fn (PaymentStatus $s): string => $s->value, PaymentStatus::cases())),
                    ),
                ], Response::HTTP_BAD_REQUEST);
            }
        }

        return new JsonResponse(array_map(static fn (PaymentView $p): array => [
            'id' => $p->id->toRfc4122(),
            'status' => $p->status->value,
            'amountCents' => $p->amountCents,
            'currency' => Money::CURRENCY,
            'createdAt' => $p->createdAt->format(self::DATETIME),
            'expiresAt' => $p->expiresAt->format(self::DATETIME),
            'paidAt' => $p->paidAt?->format(self::DATETIME),
            'refundedAt' => $p->refundedAt?->format(self::DATETIME),
            'expiredAt' => $p->expiredAt?->format(self::DATETIME),
            'booking' => [
                'id' => $p->bookingNumber,
                'status' => $p->bookingStatus->value,
                'startAt' => $p->bookingStartAt->format(self::DATETIME),
                'endAt' => $p->bookingEndAt->format(self::DATETIME),
                'priceCents' => $p->bookingPriceCents,
                'service' => ['slug' => $p->serviceSlug, 'label' => $p->serviceName],
            ],
            'customer' => [
                'id' => $p->customer->id,
                'firstName' => $p->customer->firstName,
                'lastName' => $p->customer->lastName,
                'email' => $p->customer->email,
            ],
        ], $listPayments(new ListPaymentsQuery($status))));
    }
}
