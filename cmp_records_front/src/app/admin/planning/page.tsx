"use client"

import { useCallback, useMemo, useState } from "react"
import { AlertCircle, CalendarPlus, CalendarX, CheckCircle, Loader2, Printer, RefreshCw, X } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { PlanningBookingDialog } from "@/components/admin/planning/planning-booking-dialog"
import { PlanningBookingSheet } from "@/components/admin/planning/planning-booking-sheet"
import { DAY_VIEWS, PlanningCalendar } from "@/components/admin/planning/planning-calendar"
import type { PlanningSelection, PlanningViewState } from "@/components/admin/planning/planning-calendar"
import { PlanningClosureDialog } from "@/components/admin/planning/planning-closure-dialog"
import { PlanningPrintSheet } from "@/components/admin/planning/planning-print-sheet"
import { PlanningSelectionMenu } from "@/components/admin/planning/planning-selection-menu"
import { PlanningSummary } from "@/components/admin/planning/planning-summary"
import { useAdminPlanning } from "@/hooks/useAdminPlanning"
import { useMediaQuery } from "@/hooks/useMediaQuery"
import { useStudioSchedule } from "@/hooks/useStudioSchedule"
import type { NewClosure } from "@/hooks/useStudioSchedule"
import { formatLongDate, isoDayOfWeek, printableBookingsOfDay } from "@/lib/planning"
import { MINUTES_PER_DAY, intervalsForDay, studioNow, toMinutes } from "@/lib/studio-availability"
import { cn } from "@/lib/utils"

// Tailwind md = 768 px : en dessous, vue liste du jour
const MOBILE_QUERY = "(max-width: 767px)"

const shortDate = (date: string): string => `${date.slice(8, 10)}/${date.slice(5, 7)}/${date.slice(0, 4)}`

export default function AdminPlanningPage() {
    const schedule = useStudioSchedule()
    const { range, planning, isLoading, error, requestRange, reload, saveNote, cancelBooking, createBooking } = useAdminPlanning()
    const isMobile = useMediaQuery(MOBILE_QUERY)

    const [view, setView] = useState<PlanningViewState | null>(null)
    const [showCancelled, setShowCancelled] = useState(false)
    const [selectedId, setSelectedId] = useState<number | null>(null)
    const [selection, setSelection] = useState<PlanningSelection | null>(null)
    const [bookingDraft, setBookingDraft] = useState<PlanningSelection | null>(null)
    const [closureDraft, setClosureDraft] = useState<PlanningSelection | null>(null)
    const [notice, setNotice] = useState<string | null>(null)

    const handleViewChange = useCallback(
        (next: PlanningViewState) => {
            // datesSet est rappelé quand les heures affichées changent : pas de rendu si rien n'a bougé
            setView((prev) =>
                prev &&
                prev.viewType === next.viewType &&
                prev.currentDate === next.currentDate &&
                prev.range.from === next.range.from &&
                prev.range.to === next.range.to
                    ? prev
                    : next,
            )
            requestRange(next.range)
        },
        [requestRange],
    )

    // Données de la période affichée seulement (les précédentes restent à l'écran pendant le chargement)
    const isCurrent = planning !== null && range !== null && planning.period.from === range.from && planning.period.to === range.to
    const bookings = useMemo(() => planning?.bookings ?? [], [planning])
    const visibleBookings = useMemo(
        () => (showCancelled ? bookings : bookings.filter((b) => b.status !== "cancelled")),
        [bookings, showCancelled],
    )
    const cancelledCount = bookings.length - bookings.filter((b) => b.status !== "cancelled").length
    const closures = useMemo(() => planning?.closures ?? [], [planning])
    const selectedBooking = bookings.find((b) => b.id === selectedId) ?? null

    const isDayView = view !== null && DAY_VIEWS.includes(view.viewType)
    const currentDay = view?.currentDate ?? studioNow().date
    const dayFigures = isCurrent ? (planning.days.find((d) => d.date === currentDay) ?? null) : null
    const figures = isCurrent ? (isDayView ? dayFigures : planning.totals) : null
    const summaryTitle =
        isDayView || !range
            ? `Récapitulatif du ${formatLongDate(currentDay)}`
            : `Récapitulatif du ${shortDate(range.from)} au ${shortDate(range.to)}`

    // Jour imprimé : jour affiché en vue jour, sinon jour courant du calendrier (aujourd'hui s'il est visible)
    const printDay = currentDay
    const canPrint = isCurrent && printDay >= planning.period.from && printDay <= planning.period.to
    const printBookings = useMemo(() => printableBookingsOfDay(bookings, printDay), [bookings, printDay])
    const printClosures = useMemo(
        () => closures.filter((c) => intervalsForDay([c], printDay).length > 0),
        [closures, printDay],
    )

    /** Brouillon sans sélection (boutons de la barre d'outils, accessibles au clavier) : jour courant, à l'ouverture. */
    const draftForCurrentDay = (): PlanningSelection => {
        const isoDay = isoDayOfWeek(currentDay)
        const opening = schedule.openingDays.find((d) => d.dayOfWeek === isoDay)
        const start = opening?.open ? toMinutes(opening.opensAt) : 10 * 60
        return { date: currentDay, lastDate: currentDay, startMinutes: start, endMinutes: Math.min(MINUTES_PER_DAY, start + 60), allDay: false }
    }

    const handleCreateClosure = async (closure: NewClosure) => {
        const result = await schedule.createClosure(closure)
        if (result.ok) {
            setNotice("Fermeture ajoutée.")
            reload()
        }
        return result
    }

    const handleCreateBooking: typeof createBooking = async (input) => {
        const result = await createBooking(input)
        if (result.ok) setNotice(result.message ?? "Réservation enregistrée.")
        return result
    }

    const conflicts = schedule.conflicts?.bookings.filter((b) => b.status !== "cancelled") ?? []

    if (schedule.error) {
        return (
            <Card className="border-gray-700 bg-gray-900/50">
                <CardContent className="p-8 text-center" role="alert">
                    <AlertCircle className="mx-auto mb-4 h-12 w-12 text-red-500" aria-hidden="true" />
                    <h2 className="text-lg font-semibold">Erreur de chargement</h2>
                    <p className="mt-2 text-sm text-gray-400">{schedule.error}</p>
                    <Button
                        variant="outline"
                        onClick={() => void schedule.refresh()}
                        className="mt-6 border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                    >
                        Réessayer
                    </Button>
                </CardContent>
            </Card>
        )
    }

    return (
        <div className="space-y-6">
            <p className="text-gray-400">
                Séances, fermetures et acomptes du studio. Cliquez sur une séance pour la détailler, sélectionnez une plage
                vide pour ajouter une réservation ou une fermeture.
            </p>

            {notice && (
                <div role="status" className="flex items-start gap-2 rounded-md border border-green-700 bg-green-900/40 p-3 text-sm text-green-200">
                    <CheckCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                    <span className="flex-1">{notice}</span>
                    <button
                        type="button"
                        onClick={() => setNotice(null)}
                        className="rounded p-0.5 hover:bg-green-800/50 focus-visible:outline-2 focus-visible:outline-yellow-400"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                        <span className="sr-only">Masquer le message</span>
                    </button>
                </div>
            )}

            {conflicts.length > 0 && schedule.conflicts && (
                <div role="alert" className="flex items-start gap-2 rounded-md border border-yellow-700 bg-yellow-900/30 p-3 text-sm text-yellow-100">
                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                    <div className="flex-1">
                        <p>
                            {conflicts.length} réservation(s) confirmée(s) chevauchent la fermeture « {schedule.conflicts.closure.reasonLabel} »
                            et n&apos;ont pas été annulées :
                        </p>
                        <ul className="mt-1 list-disc pl-5">
                            {conflicts.map((b) => (
                                <li key={b.id}>
                                    {/* Ouvrable seulement si la séance est dans la période affichée */}
                                    {bookings.some((pb) => pb.id === b.id) ? (
                                        <button
                                            type="button"
                                            onClick={() => setSelectedId(b.id)}
                                            className="underline underline-offset-2 hover:text-yellow-300 focus-visible:outline-2 focus-visible:outline-yellow-400"
                                        >
                                            n° {b.id}, {b.clientName}, {b.serviceLabel}
                                        </button>
                                    ) : (
                                        <span>
                                            n° {b.id}, {b.clientName}, {b.serviceLabel} (hors de la période affichée)
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <button
                        type="button"
                        onClick={schedule.dismissConflicts}
                        className="rounded p-0.5 hover:bg-yellow-800/50 focus-visible:outline-2 focus-visible:outline-yellow-400"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                        <span className="sr-only">Masquer la liste</span>
                    </button>
                </div>
            )}

            <PlanningSummary title={summaryTitle} figures={figures} isLoading={isLoading} />

            <div className="flex flex-wrap items-center gap-3">
                <div className="flex items-center gap-2">
                    <Switch
                        id="planning-show-cancelled"
                        checked={showCancelled}
                        onCheckedChange={setShowCancelled}
                        className="data-[state=checked]:bg-yellow-400"
                    />
                    <Label htmlFor="planning-show-cancelled" className="text-gray-300">
                        Afficher les annulées{cancelledCount > 0 ? ` (${cancelledCount})` : ""}
                    </Label>
                </div>
                <div className="flex flex-wrap gap-2 sm:ml-auto">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setBookingDraft(draftForCurrentDay())}
                        disabled={schedule.isLoading}
                        className="border-gray-600 bg-transparent text-gray-200 hover:bg-gray-800 hover:text-yellow-400"
                    >
                        <CalendarPlus className="mr-2 h-4 w-4" aria-hidden="true" />
                        Ajouter une réservation
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setClosureDraft(draftForCurrentDay())}
                        disabled={schedule.isLoading}
                        className="border-gray-600 bg-transparent text-gray-200 hover:bg-gray-800 hover:text-yellow-400"
                    >
                        <CalendarX className="mr-2 h-4 w-4" aria-hidden="true" />
                        Ajouter une fermeture
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => window.print()}
                        disabled={!canPrint}
                        className="bg-yellow-400 text-black hover:bg-yellow-500"
                    >
                        <Printer className="mr-2 h-4 w-4" aria-hidden="true" />
                        Imprimer la journée
                        <span className="sr-only"> du {formatLongDate(printDay)}</span>
                        <span aria-hidden="true" className="ml-1 hidden lg:inline">
                            ({shortDate(printDay)})
                        </span>
                    </Button>
                </div>
            </div>

            {error && (
                <div role="alert" className="flex flex-wrap items-center gap-3 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                    <AlertCircle className="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span className="flex-1">{error}</span>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={reload}
                        className="border-red-600 bg-transparent text-red-100 hover:bg-red-800/50"
                    >
                        <RefreshCw className="mr-2 h-4 w-4" aria-hidden="true" />
                        Réessayer
                    </Button>
                </div>
            )}

            <Card className="relative border-gray-700 bg-gray-900/50">
                <CardContent className={cn("p-2 sm:p-4", isLoading && "opacity-80")}>
                    <div role="status" aria-live="polite" className={cn("mb-2 flex items-center gap-2 text-sm text-gray-400", !isLoading && "sr-only")}>
                        {isLoading && (
                            <>
                                <Loader2 className="h-4 w-4 animate-spin text-yellow-400" aria-hidden="true" />
                                Chargement du planning…
                            </>
                        )}
                    </div>
                    {schedule.isLoading ? (
                        <div className="flex items-center justify-center p-8 text-gray-400">
                            <Loader2 className="mr-2 h-5 w-5 animate-spin text-yellow-400" aria-hidden="true" />
                            Chargement des horaires du studio…
                        </div>
                    ) : (
                        <PlanningCalendar
                            bookings={visibleBookings}
                            closures={closures}
                            openingDays={schedule.openingDays}
                            slotMinutes={schedule.slotMinutes}
                            isMobile={isMobile}
                            onViewChange={handleViewChange}
                            onBookingClick={setSelectedId}
                            onSelect={setSelection}
                        />
                    )}
                </CardContent>
            </Card>

            <Legend />

            <PlanningBookingSheet
                booking={selectedBooking}
                onOpenChange={(open) => !open && setSelectedId(null)}
                onSaveNote={saveNote}
                onCancel={cancelBooking}
            />
            <PlanningSelectionMenu
                selection={selection}
                onClose={() => setSelection(null)}
                onAddBooking={(s) => {
                    setSelection(null)
                    setBookingDraft(s)
                }}
                onAddClosure={(s) => {
                    setSelection(null)
                    setClosureDraft(s)
                }}
            />
            <PlanningBookingDialog
                draft={bookingDraft}
                openingDays={schedule.openingDays}
                slotMinutes={schedule.slotMinutes}
                onClose={() => setBookingDraft(null)}
                onCreate={handleCreateBooking}
            />
            <PlanningClosureDialog
                draft={closureDraft}
                slotMinutes={schedule.slotMinutes}
                onClose={() => setClosureDraft(null)}
                onCreate={handleCreateClosure}
            />
            {canPrint && <PlanningPrintSheet day={printDay} bookings={printBookings} closures={printClosures} />}
        </div>
    )
}

/** Légende des statuts (rendu sans dépendre de la seule couleur : hachures, pointillés, texte barré). */
function Legend() {
    return (
        <Card className="border-gray-700 bg-gray-900/50">
            <CardContent className="p-4">
                <h2 id="planning-legend" className="mb-3 text-sm font-semibold text-gray-300">
                    Légende
                </h2>
                <ul aria-labelledby="planning-legend" className="flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-300">
                    <li className="flex items-center gap-2">
                        <span aria-hidden="true" className="h-4 w-6 rounded border border-gray-300 bg-gray-300" />
                        Confirmée (couleur du service)
                    </li>
                    <li className="flex items-center gap-2">
                        <span
                            aria-hidden="true"
                            className="h-4 w-6 rounded border-2 border-dashed border-black bg-gray-300"
                            style={{ backgroundImage: "repeating-linear-gradient(135deg, rgba(0,0,0,0.18) 0 6px, transparent 6px 12px)" }}
                        />
                        En attente d&apos;acompte (hachurée, bordure pointillée)
                    </li>
                    <li className="flex items-center gap-2">
                        <span aria-hidden="true" className="h-4 w-6 rounded bg-gray-300 opacity-55" />
                        <span>
                            <span className="line-through">Annulée</span> (estompée et barrée, masquée par défaut)
                        </span>
                    </li>
                    <li className="flex items-center gap-2">
                        <span aria-hidden="true" className="h-4 w-6 rounded bg-gray-600 opacity-70" />
                        Fermeture
                    </li>
                    <li className="flex items-center gap-2">
                        <span aria-hidden="true" className="h-4 w-6 rounded bg-gray-700/60" />
                        Hors horaires d&apos;ouverture
                    </li>
                </ul>
            </CardContent>
        </Card>
    )
}
