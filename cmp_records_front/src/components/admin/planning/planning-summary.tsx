import { formatCents } from "@/lib/money"
import { formatBookedHours } from "@/lib/planning"
import type { PlanningFigures } from "@/lib/planning"

interface PlanningSummaryProps {
    /** Titre de la zone : « Récapitulatif du lundi 14 décembre 2026 » ou de la période */
    title: string
    figures: PlanningFigures | null
    isLoading: boolean
}

interface SummaryItem {
    label: string
    value: string
    detail?: string
}

function itemsOf(f: PlanningFigures): SummaryItem[] {
    return [
        {
            label: "Séances confirmées",
            value: String(f.confirmedBookings),
            detail: f.cancelledBookings > 0 ? `${f.cancelledBookings} annulée(s)` : undefined,
        },
        { label: "En attente d'acompte", value: String(f.pendingBookings) },
        { label: "Heures réservées", value: formatBookedHours(f.bookedMinutes), detail: "Séances confirmées" },
        {
            label: "Acomptes encaissés",
            value: formatCents(f.depositsCollectedCents),
            detail:
                f.depositsRefundedCents > 0
                    ? `dont ${formatCents(f.depositsRefundedCents)} remboursés (net ${formatCents(f.depositsNetCents)})`
                    : undefined,
        },
        {
            label: "Restant à recevoir",
            value: formatCents(f.depositsOutstandingCents),
            detail: `dont ${formatCents(f.depositsDueAtStudioCents)} au studio, ${formatCents(f.depositsAwaitingPaymentCents)} en ligne en attente`,
        },
    ]
}

/** Chiffres du jour (vue jour) ou de la période (vues semaine et mois), montants depuis les centimes du back. */
export function PlanningSummary({ title, figures, isLoading }: PlanningSummaryProps) {
    return (
        <section aria-labelledby="planning-summary-title" aria-busy={isLoading} className="space-y-3">
            <h2 id="planning-summary-title" className="text-sm font-semibold text-gray-300">
                {title}
            </h2>
            <dl className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                {(figures ? itemsOf(figures) : PLACEHOLDER).map((item) => (
                    <div key={item.label} className="rounded-xl border border-gray-700 bg-gray-900/50 p-4">
                        <dt className="text-xs font-medium text-gray-400">{item.label}</dt>
                        <dd className="mt-1 text-xl font-bold text-white">{figures ? item.value : "—"}</dd>
                        {figures && item.detail && <dd className="mt-1 text-xs text-gray-400">{item.detail}</dd>}
                    </div>
                ))}
            </dl>
        </section>
    )
}

const PLACEHOLDER: SummaryItem[] = [
    "Séances confirmées",
    "En attente d'acompte",
    "Heures réservées",
    "Acomptes encaissés",
    "Restant à recevoir",
].map((label) => ({ label, value: "—" }))
