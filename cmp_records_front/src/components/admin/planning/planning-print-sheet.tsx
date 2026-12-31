"use client"

import { createPortal } from "react-dom"
import { useIsClient } from "@/hooks/useMediaQuery"
import type { AdminClosure } from "@/hooks/useStudioSchedule"
import { customerName, formatLongDate, formatTimeRange } from "@/lib/planning"
import type { PlanningBooking } from "@/lib/planning"
import { formatClosurePeriod } from "@/lib/studio-availability"

interface PlanningPrintSheetProps {
    day: string
    /** Séances du jour déjà filtrées (non annulées) et triées : printableBookingsOfDay */
    bookings: PlanningBooking[]
    closures: AdminClosure[]
}

/**
 * Feuille de la journée pour l'impression (bouton « Imprimer la journée ») : rendue dans un portail directement sous
 * <body>, cachée à l'écran (`hidden print:block`). À l'impression, tout le reste de <body> (barre latérale,
 * en-tête, calendrier, fenêtres) est masqué par la règle @media print ci-dessous, active seulement sur cette page.
 */
export function PlanningPrintSheet({ day, bookings, closures }: PlanningPrintSheetProps) {
    const isClient = useIsClient()
    if (!isClient) return null

    return createPortal(
        <div className="planning-print-root hidden print:block">
            <h1 className="text-xl font-bold">Planning du {formatLongDate(day)}</h1>
            <p className="mb-4 text-sm">
                CMP Records · {bookings.length === 0 ? "aucune séance" : `${bookings.length} séance(s)`}, hors séances annulées
            </p>

            {closures.length > 0 && (
                <ul className="mb-4 text-sm">
                    {closures.map((c) => (
                        <li key={c.id}>
                            Fermeture ({c.reasonLabel}) : {formatClosurePeriod(c)}
                            {c.comment ? `, ${c.comment}` : ""}
                        </li>
                    ))}
                </ul>
            )}

            {bookings.length > 0 && (
                <table className="planning-print-table w-full border-collapse text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Heures</th>
                            <th scope="col">Client</th>
                            <th scope="col">Téléphone</th>
                            <th scope="col">Service</th>
                            <th scope="col">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        {bookings.map((b) => (
                            <tr key={b.id}>
                                <td className="whitespace-nowrap">
                                    {formatTimeRange(b.startAt, b.endAt)}
                                    {b.status === "pending" && <div className="text-xs">(en attente d&apos;acompte)</div>}
                                </td>
                                <td>{customerName(b.customer)}</td>
                                <td className="whitespace-nowrap">{b.customer.phone?.trim() || "—"}</td>
                                <td>{b.service.name}</td>
                                <td className="whitespace-pre-line">{b.internalNote ?? ""}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}

            <style jsx global>{`
                @media print {
                    @page {
                        margin: 1.5cm;
                    }
                    html,
                    body {
                        background: #fff !important;
                        color: #000 !important;
                    }
                    body > :not(.planning-print-root) {
                        display: none !important;
                    }
                    .planning-print-root {
                        color: #000;
                    }
                    .planning-print-table th,
                    .planning-print-table td {
                        border: 1px solid #000;
                        padding: 4px 6px;
                        text-align: left;
                        vertical-align: top;
                    }
                    .planning-print-table thead {
                        display: table-header-group;
                    }
                    .planning-print-table tr {
                        break-inside: avoid;
                    }
                }
            `}</style>
        </div>,
        document.body,
    )
}
