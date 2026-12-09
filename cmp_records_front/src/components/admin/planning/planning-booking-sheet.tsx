"use client"

import { useId, useState } from "react"
import type React from "react"
import { AlertCircle, CheckCircle, Loader2, Mail, Phone, Save, XCircle } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Label } from "@/components/ui/label"
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from "@/components/ui/sheet"
import { Textarea } from "@/components/ui/textarea"
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog"
import type { PlanningActionResult } from "@/hooks/useAdminPlanning"
import { BOOKING_STATUS_BADGES } from "@/lib/bookings"
import { safeHexColor } from "@/lib/color"
import { formatCents, formatPrice } from "@/lib/money"
import {
    DEPOSIT_STATUS_LABELS,
    INTERNAL_NOTE_MAX_LENGTH,
    ORIGIN_LABELS,
    cancellationDepositNotice,
    countCharacters,
    customerName,
    formatLongDate,
    formatTimeRange,
    hasStarted,
    wallDate,
} from "@/lib/planning"
import type { PlanningBooking } from "@/lib/planning"
import { formatMinutes } from "@/lib/services"
import { cn } from "@/lib/utils"

interface PlanningBookingSheetProps {
    booking: PlanningBooking | null
    onOpenChange: (open: boolean) => void
    onSaveNote: (id: number, note: string | null) => Promise<PlanningActionResult>
    onCancel: (id: number) => Promise<PlanningActionResult>
}

/** Détail d'une séance du planning : client, séance, acompte, note interne et annulation par le studio. */
export function PlanningBookingSheet({ booking, onOpenChange, onSaveNote, onCancel }: PlanningBookingSheetProps) {
    return (
        <Sheet open={booking !== null} onOpenChange={onOpenChange}>
            <SheetContent side="right" className="w-full overflow-y-auto border-gray-800 bg-gray-950 text-white sm:max-w-md">
                {booking && (
                    <BookingDetails key={booking.id} booking={booking} onSaveNote={onSaveNote} onCancel={onCancel} />
                )}
            </SheetContent>
        </Sheet>
    )
}

function DetailRow({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="grid grid-cols-[8rem_1fr] gap-2 py-1.5 text-sm">
            <dt className="text-gray-400">{label}</dt>
            <dd className="min-w-0 break-words text-gray-100">{children}</dd>
        </div>
    )
}

function BookingDetails({
    booking,
    onSaveNote,
    onCancel,
}: {
    booking: PlanningBooking
    onSaveNote: PlanningBookingSheetProps["onSaveNote"]
    onCancel: PlanningBookingSheetProps["onCancel"]
}) {
    const [confirmOpen, setConfirmOpen] = useState(false)
    const [isCancelling, setIsCancelling] = useState(false)
    const [cancelMessage, setCancelMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)

    const { customer, deposit } = booking
    const status = BOOKING_STATUS_BADGES[booking.status]
    const started = hasStarted(booking)
    const phone = customer.phone?.trim() || null

    const confirmCancel = async () => {
        setIsCancelling(true)
        const result = await onCancel(booking.id)
        setIsCancelling(false)
        setConfirmOpen(false)
        setCancelMessage(
            result.ok
                ? { type: "success", text: "Séance annulée. Le planning a été mis à jour." }
                : { type: "error", text: result.message },
        )
    }

    return (
        <>
            <SheetHeader className="border-b border-gray-800 pr-10">
                <SheetTitle className="text-white">
                    {customerName(customer)} · {booking.service.name}
                </SheetTitle>
                <SheetDescription className="text-gray-400">
                    Réservation n° {booking.id}, {formatLongDate(wallDate(booking.startAt))} de{" "}
                    {formatTimeRange(booking.startAt, booking.endAt).replace(" – ", " à ")}
                </SheetDescription>
                <div className="pt-1">
                    <Badge variant="outline" className={status.className}>
                        {status.label}
                    </Badge>
                </div>
            </SheetHeader>

            <div className="space-y-6 px-4 pb-6">
                <section aria-labelledby="planning-sheet-customer">
                    <h3 id="planning-sheet-customer" className="mb-1 text-sm font-semibold text-yellow-400">
                        Client
                    </h3>
                    <dl>
                        <DetailRow label="Nom">
                            {customerName(customer)}
                            {customer.deleted && (
                                <Badge variant="outline" className="ml-2 border-gray-600 text-gray-300">
                                    Compte supprimé
                                </Badge>
                            )}
                        </DetailRow>
                        <DetailRow label="Téléphone">
                            {phone ? (
                                <a
                                    href={`tel:${phone.replace(/[^\d+]/g, "")}`}
                                    className="inline-flex items-center gap-1 text-yellow-300 underline-offset-2 hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-yellow-400"
                                >
                                    <Phone className="h-3.5 w-3.5" aria-hidden="true" />
                                    {phone}
                                </a>
                            ) : (
                                <span className="text-gray-500">Non renseigné</span>
                            )}
                        </DetailRow>
                        <DetailRow label="E-mail">
                            {customer.email && !customer.deleted ? (
                                <a
                                    href={`mailto:${customer.email}`}
                                    className="inline-flex items-center gap-1 break-all text-yellow-300 underline-offset-2 hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-yellow-400"
                                >
                                    <Mail className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    {customer.email}
                                </a>
                            ) : (
                                <span className="text-gray-500">
                                    {customer.deleted ? "Indisponible (compte supprimé)" : "Non renseigné"}
                                </span>
                            )}
                        </DetailRow>
                    </dl>
                </section>

                <section aria-labelledby="planning-sheet-session">
                    <h3 id="planning-sheet-session" className="mb-1 text-sm font-semibold text-yellow-400">
                        Séance
                    </h3>
                    <dl>
                        <DetailRow label="Service">
                            <span className="inline-flex items-center gap-2">
                                <span
                                    aria-hidden="true"
                                    className="h-3 w-3 shrink-0 rounded"
                                    style={{ backgroundColor: safeHexColor(booking.service.color) }}
                                />
                                {booking.service.name}
                            </span>
                        </DetailRow>
                        <DetailRow label="Durée">{formatMinutes(booking.durationMinutes)}</DetailRow>
                        <DetailRow label="Prix">{formatPrice(booking.priceCents)}</DetailRow>
                        <DetailRow label="Acompte">
                            {deposit ? (
                                <>
                                    {formatCents(deposit.amountCents)} ·{" "}
                                    <span className={cn(deposit.status === "due_at_studio" && "font-semibold text-yellow-300")}>
                                        {DEPOSIT_STATUS_LABELS[deposit.status]}
                                    </span>
                                </>
                            ) : (
                                <span className="text-gray-500">Aucun</span>
                            )}
                        </DetailRow>
                        <DetailRow label="Origine">{ORIGIN_LABELS[booking.origin]}</DetailRow>
                    </dl>
                </section>

                <InternalNoteEditor booking={booking} onSave={onSaveNote} />

                {cancelMessage && (
                    <p
                        role={cancelMessage.type === "error" ? "alert" : "status"}
                        className={cn(
                            "flex items-start gap-2 rounded-md border p-3 text-sm",
                            cancelMessage.type === "success"
                                ? "border-green-700 bg-green-900/40 text-green-200"
                                : "border-red-700 bg-red-900/50 text-red-200",
                        )}
                    >
                        {cancelMessage.type === "success" ? (
                            <CheckCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        ) : (
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        )}
                        {cancelMessage.text}
                    </p>
                )}

                {/* Règle du back : le studio peut annuler à tout moment, sauf une réservation déjà annulée */}
                {booking.status !== "cancelled" && (
                    <section aria-labelledby="planning-sheet-cancel" className="border-t border-gray-800 pt-4">
                        <h3 id="planning-sheet-cancel" className="sr-only">
                            Annulation
                        </h3>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmOpen(true)}
                            className="w-full border-red-700 text-red-300 hover:bg-red-900/40 hover:text-red-200"
                        >
                            <XCircle className="mr-2 h-4 w-4" aria-hidden="true" />
                            Annuler la séance
                        </Button>
                        {started && (
                            <p className="mt-2 text-xs text-gray-400">
                                Séance commencée ou passée : l&apos;annulation ne prévient pas le client.
                            </p>
                        )}
                    </section>
                )}
            </div>

            <AlertDialog open={confirmOpen} onOpenChange={(open) => !isCancelling && setConfirmOpen(open)}>
                <AlertDialogContent className="border-gray-700 bg-gray-900 text-white">
                    <AlertDialogHeader>
                        <AlertDialogTitle>Annuler la séance n° {booking.id} ?</AlertDialogTitle>
                        <AlertDialogDescription asChild>
                            <div className="space-y-2 text-sm text-gray-400">
                                <p>
                                    {customerName(customer)}, {booking.service.name}, {formatLongDate(wallDate(booking.startAt))}{" "}
                                    ({formatTimeRange(booking.startAt, booking.endAt)}).
                                </p>
                                <p className="font-medium text-gray-200">{cancellationDepositNotice(booking)}</p>
                                <p>
                                    {started
                                        ? "La séance a commencé ou est passée : aucun e-mail ne sera envoyé au client."
                                        : "Le client sera prévenu par e-mail. Le créneau redevient réservable."}
                                </p>
                            </div>
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel
                            disabled={isCancelling}
                            className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-white"
                        >
                            Garder la séance
                        </AlertDialogCancel>
                        <AlertDialogAction
                            disabled={isCancelling}
                            onClick={(e) => {
                                e.preventDefault() // garder la fenêtre ouverte pendant l'appel
                                void confirmCancel()
                            }}
                            className="bg-red-600 text-white hover:bg-red-700"
                        >
                            {isCancelling && <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />}
                            Annuler la séance
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    )
}

type NoteState = { kind: "idle" } | { kind: "saving" } | { kind: "saved" } | { kind: "error"; message: string }

/** Note interne (jamais visible du client) : PATCH /admin/bookings/{id}/note, vide = effacement. */
function InternalNoteEditor({ booking, onSave }: { booking: PlanningBooking; onSave: PlanningBookingSheetProps["onSaveNote"] }) {
    const id = useId()
    const [note, setNote] = useState(booking.internalNote ?? "")
    const [state, setState] = useState<NoteState>({ kind: "idle" })

    const length = countCharacters(note)
    const tooLong = length > INTERNAL_NOTE_MAX_LENGTH
    // Le back retire les espaces de début et de fin : même comparaison ici
    const dirty = note.trim() !== (booking.internalNote ?? "")

    const save = async (e: React.FormEvent) => {
        e.preventDefault()
        if (tooLong || !dirty) return
        setState({ kind: "saving" })
        const trimmed = note.trim()
        const result = await onSave(booking.id, trimmed === "" ? null : trimmed)
        if (result.ok) {
            setNote(trimmed)
            setState({ kind: "saved" })
        } else {
            setState({ kind: "error", message: result.message })
        }
    }

    return (
        <form onSubmit={save} aria-labelledby={`${id}-title`} className="space-y-2">
            <h3 id={`${id}-title`} className="text-sm font-semibold text-yellow-400">
                Note interne
            </h3>
            <Label htmlFor={`${id}-note`} className="text-gray-300">
                Visible uniquement par le studio
            </Label>
            <Textarea
                id={`${id}-note`}
                rows={4}
                value={note}
                onChange={(e) => {
                    setNote(e.target.value)
                    if (state.kind !== "saving") setState({ kind: "idle" })
                }}
                aria-describedby={`${id}-count`}
                aria-invalid={tooLong}
                className="border-gray-600 bg-gray-800/50 text-white focus:border-yellow-400 focus-visible:ring-yellow-400"
            />
            <div className="flex items-center justify-between gap-2">
                <p id={`${id}-count`} className={cn("text-xs", tooLong ? "font-semibold text-red-300" : "text-gray-400")}>
                    {length} / {INTERNAL_NOTE_MAX_LENGTH} caractères
                    {tooLong && " : note trop longue"}
                </p>
                <Button
                    type="submit"
                    size="sm"
                    disabled={!dirty || tooLong || state.kind === "saving"}
                    className="bg-yellow-400 text-black hover:bg-yellow-500"
                >
                    {state.kind === "saving" ? (
                        <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                    ) : (
                        <Save className="mr-2 h-4 w-4" aria-hidden="true" />
                    )}
                    {state.kind === "saving" ? "Enregistrement…" : "Enregistrer la note"}
                </Button>
            </div>
            <div aria-live="polite" className="text-xs">
                {state.kind === "saved" && (
                    <p className="flex items-center gap-1 text-green-300">
                        <CheckCircle className="h-3.5 w-3.5" aria-hidden="true" />
                        {note === "" ? "Note effacée." : "Note enregistrée."}
                    </p>
                )}
                {dirty && state.kind === "idle" && <p className="text-gray-400">Modifications non enregistrées.</p>}
            </div>
            {state.kind === "error" && (
                <p role="alert" className="flex items-start gap-2 rounded-md border border-red-700 bg-red-900/50 p-2 text-xs text-red-200">
                    <AlertCircle className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                    {state.message}
                </p>
            )}
        </form>
    )
}
