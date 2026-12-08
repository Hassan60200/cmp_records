import { Receipt } from "lucide-react"
import { formatCents, formatPrice } from "@/lib/money"
import type { DepositEstimate } from "@/lib/deposit"
import { formatMinutes } from "@/lib/services"
import type { BookableService } from "@/lib/services"

interface BookingSummaryProps {
    service: BookableService | null
    durationMinutes: number | null
    estimatedPriceCents: number | null
    /** Acompte et solde estimés avec le pourcentage et le minimum du service (null : service sans tarif). */
    depositEstimate: DepositEstimate | null
}

/**
 * Récapitulatif de la séance choisie : durée et **estimation** du prix (prix horaire × durée, arrondi au centime).
 * Le prix définitif est calculé et figé par le back à la création de la réservation. Service à prix positif :
 * acompte payé en ligne et reste à payer au studio, eux aussi estimés (le montant exact est affiché par Stripe).
 */
export function BookingSummary({ service, durationMinutes, estimatedPriceCents, depositEstimate }: BookingSummaryProps) {
    if (!service || durationMinutes === null) return null

    let price: string
    if (service.hourlyPriceCents === null) price = "Tarif à définir : le studio vous communiquera le prix."
    else if (estimatedPriceCents === 0) price = "Gratuit"
    else price = `${formatPrice(estimatedPriceCents)} TTC (estimation)`

    return (
        <section
            aria-labelledby="booking-summary-title"
            aria-live="polite"
            className="space-y-2 rounded-md border border-yellow-400/30 bg-yellow-400/5 p-4 text-sm"
        >
            <h3 id="booking-summary-title" className="flex items-center font-semibold text-white">
                <Receipt className="mr-2 h-4 w-4 text-yellow-400" aria-hidden="true" />
                Récapitulatif
            </h3>
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                <dt className="text-gray-400">Service</dt>
                <dd className="text-gray-200">{service.name}</dd>
                <dt className="text-gray-400">Durée</dt>
                <dd className="text-gray-200">{formatMinutes(durationMinutes)}</dd>
                <dt className="text-gray-400">Prix estimé</dt>
                <dd className="font-medium text-yellow-300">{price}</dd>
                {depositEstimate && depositEstimate.depositCents !== null && (
                    <>
                        <dt className="text-gray-400">Acompte en ligne</dt>
                        <dd className="font-medium text-white">
                            {formatPrice(depositEstimate.depositCents)} TTC ({depositEstimate.percent} %)
                        </dd>
                        <dt className="text-gray-400">Reste à payer au studio</dt>
                        <dd className="text-gray-200">{formatPrice(depositEstimate.balanceCents)} TTC</dd>
                    </>
                )}
            </dl>
            {depositEstimate && depositEstimate.depositCents === null && depositEstimate.balanceCents > 0 && (
                <p className="text-xs text-gray-400">
                    Aucun acompte en ligne : son montant serait inférieur à {formatCents(depositEstimate.minDepositCents)}. La
                    séance est réglée au studio.
                </p>
            )}
            {service.hourlyPriceCents !== null && service.hourlyPriceCents > 0 && (
                <p className="text-xs text-gray-400">
                    Estimation : prix horaire × durée, arrondi au centime. Le prix définitif est fixé à la confirmation de
                    la réservation.
                </p>
            )}
        </section>
    )
}
