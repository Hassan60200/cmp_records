"use client"

import { useState } from "react"
import { AlertCircle, CalendarX, CheckCircle, Loader2, Trash2, X, XCircle } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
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
import { OpeningHoursEditor } from "@/components/admin/opening-hours-editor"
import { ClosureForm } from "@/components/admin/closure-form"
import { useStudioSchedule } from "@/hooks/useStudioSchedule"
import type { AdminClosure, ConflictingBooking } from "@/hooks/useStudioSchedule"
import { BOOKING_STATUS_BADGES, dateFormatter, timeFormatter } from "@/lib/bookings"
import { formatPrice } from "@/lib/money"
import { formatClosurePeriod, studioNow } from "@/lib/studio-availability"
import { cn } from "@/lib/utils"

type PendingAction = { kind: "deleteClosure"; closure: AdminClosure } | { kind: "cancelBooking"; booking: ConflictingBooking }

export default function AvailabilityPage() {
    const {
        openingDays,
        slotMinutes,
        closures,
        conflicts,
        isLoading,
        error,
        refresh,
        saveOpeningHours,
        createClosure,
        deleteClosure,
        cancelConflictingBooking,
        dismissConflicts,
    } = useStudioSchedule()
    const [pending, setPending] = useState<PendingAction | null>(null)
    const [isWorking, setIsWorking] = useState(false)
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)

    const confirmPending = async () => {
        if (!pending) return
        setIsWorking(true)
        if (pending.kind === "deleteClosure") {
            const result = await deleteClosure(pending.closure.id)
            setMessage(
                result.ok
                    ? { type: "success", text: `Fermeture « ${pending.closure.reasonLabel} » supprimée : les créneaux sont de nouveau réservables.` }
                    : { type: "error", text: result.message },
            )
        } else {
            const { booking } = pending
            const result = await cancelConflictingBooking(booking.id)
            setMessage(
                result.ok
                    ? { type: "success", text: `Réservation #${booking.id} annulée. ${booking.clientName} a été prévenu(e) par e-mail.` }
                    : { type: "error", text: result.message },
            )
        }
        setIsWorking(false)
        setPending(null)
    }

    if (error) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center" role="alert">
                        <AlertCircle className="h-12 w-12 text-red-500 mb-4 mx-auto" aria-hidden="true" />
                        <h2 className="text-lg font-semibold">Erreur de chargement</h2>
                        <p className="text-sm text-gray-400 mt-2">{error}</p>
                        <Button
                            variant="outline"
                            className="mt-6 border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                            onClick={refresh}
                        >
                            Réessayer
                        </Button>
                    </CardContent>
                </Card>
            </div>
        )
    }

    if (isLoading) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center" role="status">
                        <div className="animate-spin h-12 w-12 border-4 border-yellow-400 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <h2 className="text-lg font-semibold">Chargement des horaires...</h2>
                    </CardContent>
                </Card>
            </div>
        )
    }

    const now = studioNow()
    const nowWall = `${now.date}T${String(Math.floor(now.minutes / 60)).padStart(2, "0")}:${String(now.minutes % 60).padStart(2, "0")}:00`
    const activeConflicts = conflicts?.bookings.filter((b) => b.status !== "cancelled").length ?? 0

    return (
        <div className="space-y-6">
            <div>
                <p className="text-gray-400 mt-2">
                    Jours et heures d&apos;ouverture du studio, fermetures exceptionnelles (heure de Paris)
                </p>
            </div>

            {message && (
                <div
                    role={message.type === "error" ? "alert" : "status"}
                    className={cn(
                        "p-4 rounded-lg border flex items-center",
                        message.type === "error" ? "bg-red-900/50 border-red-700 text-red-200" : "bg-green-900/50 border-green-700 text-green-200",
                    )}
                >
                    {message.type === "error" ? (
                        <AlertCircle className="h-5 w-5 mr-2 shrink-0" aria-hidden="true" />
                    ) : (
                        <CheckCircle className="h-5 w-5 mr-2 shrink-0" aria-hidden="true" />
                    )}
                    {message.text}
                </div>
            )}

            <OpeningHoursEditor days={openingDays} slotMinutes={slotMinutes} onSave={saveOpeningHours} />

            <ClosureForm slotMinutes={slotMinutes} onCreate={createClosure} />

            {/* Réservations confirmées touchées par la fermeture qui vient d'être créée */}
            {conflicts && (
                <Card className={cn("border-gray-700 bg-gray-900/50", activeConflicts > 0 && "border-orange-600")}>
                    <CardHeader className="flex flex-row items-start justify-between gap-4">
                        <div>
                            <CardTitle className="text-white">
                                Réservations concernées par la fermeture « {conflicts.closure.reasonLabel} »
                            </CardTitle>
                            <CardDescription className="text-gray-400">
                                {formatClosurePeriod(conflicts.closure)}.{" "}
                                {conflicts.bookings.length === 0
                                    ? "Aucune réservation confirmée n'est concernée."
                                    : "Ces réservations n'ont pas été annulées : annulez-les ici pour prévenir les clients par e-mail."}
                            </CardDescription>
                        </div>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={dismissConflicts}
                            aria-label="Masquer les réservations concernées"
                            className="text-gray-400 hover:text-white"
                        >
                            <X className="h-4 w-4" aria-hidden="true" />
                        </Button>
                    </CardHeader>
                    {conflicts.bookings.length > 0 && (
                        <CardContent>
                            <ul className="divide-y divide-gray-800">
                                {conflicts.bookings.map((booking) => {
                                    const badge = BOOKING_STATUS_BADGES[booking.status]
                                    return (
                                        <li key={booking.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                            <div>
                                                <div className="font-medium text-white">
                                                    #{booking.id} · {booking.clientName}
                                                    {booking.email && <span className="ml-2 text-sm text-gray-400">{booking.email}</span>}
                                                </div>
                                                <div className="text-sm text-gray-300">
                                                    {booking.serviceLabel} ·{" "}
                                                    <span className="capitalize">{dateFormatter.format(booking.startAt)}</span>{" "}
                                                    {timeFormatter.format(booking.startAt)} – {timeFormatter.format(booking.endAt)} ({booking.duration}) ·{" "}
                                                    {formatPrice(booking.priceCents)}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Badge className={badge.className}>{badge.label}</Badge>
                                                {booking.status !== "cancelled" && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => setPending({ kind: "cancelBooking", booking })}
                                                        aria-label={`Annuler la réservation #${booking.id}`}
                                                        className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                    >
                                                        <XCircle className="mr-1 h-3 w-3" aria-hidden="true" />
                                                        Annuler
                                                    </Button>
                                                )}
                                            </div>
                                        </li>
                                    )
                                })}
                            </ul>
                        </CardContent>
                    )}
                </Card>
            )}

            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Fermetures exceptionnelles</CardTitle>
                    <CardDescription className="text-gray-400">
                        Supprimer une fermeture rend ses créneaux de nouveau réservables
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {closures.length === 0 ? (
                        <p className="flex items-center text-gray-400">
                            <CalendarX className="mr-2 h-4 w-4" aria-hidden="true" />
                            Aucune fermeture enregistrée.
                        </p>
                    ) : (
                        <div className="rounded-md border border-gray-700">
                            <Table>
                                <TableHeader>
                                    <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                        <TableHead className="text-gray-300">Période</TableHead>
                                        <TableHead className="text-gray-300">Motif</TableHead>
                                        <TableHead className="text-gray-300">Commentaire</TableHead>
                                        <TableHead className="text-gray-300">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {closures.map((closure) => {
                                        const isOver = closure.endAt <= nowWall
                                        return (
                                            <TableRow key={closure.id} className="border-gray-700 hover:bg-gray-800/50">
                                                <TableCell className={cn("text-white", isOver && "text-gray-500")}>
                                                    <span className="first-letter:uppercase">{formatClosurePeriod(closure)}</span>
                                                    {isOver && (
                                                        <Badge className="ml-2 bg-gray-800 text-gray-400 border-gray-600">Terminée</Badge>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className="bg-blue-900/50 text-blue-300 border-blue-700">{closure.reasonLabel}</Badge>
                                                </TableCell>
                                                <TableCell className="text-gray-300">{closure.comment ?? "—"}</TableCell>
                                                <TableCell>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => setPending({ kind: "deleteClosure", closure })}
                                                        aria-label={`Supprimer la fermeture ${formatClosurePeriod(closure)}`}
                                                        className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                    >
                                                        <Trash2 className="mr-1 h-3 w-3" aria-hidden="true" />
                                                        Supprimer
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        )
                                    })}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Confirmation : suppression de fermeture ou annulation de réservation */}
            <AlertDialog open={pending !== null} onOpenChange={(open) => !open && !isWorking && setPending(null)}>
                <AlertDialogContent className="bg-gray-900 border-gray-700 text-white">
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {pending?.kind === "deleteClosure" ? "Supprimer cette fermeture ?" : `Annuler la réservation #${pending?.kind === "cancelBooking" ? pending.booking.id : ""} ?`}
                        </AlertDialogTitle>
                        <AlertDialogDescription className="text-gray-400">
                            {pending?.kind === "deleteClosure" && (
                                <>
                                    {pending.closure.reasonLabel}, {formatClosurePeriod(pending.closure)}. Les créneaux
                                    redeviendront réservables. Cette action est irréversible.
                                </>
                            )}
                            {pending?.kind === "cancelBooking" && (
                                <>
                                    {pending.booking.serviceLabel} pour {pending.booking.clientName}, le{" "}
                                    {dateFormatter.format(pending.booking.startAt)} de {timeFormatter.format(pending.booking.startAt)} à{" "}
                                    {timeFormatter.format(pending.booking.endAt)}.
                                    <br />
                                    La réservation passera au statut « Annulée » et le client sera prévenu par e-mail. Cette
                                    action est irréversible.
                                </>
                            )}
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={isWorking} className="border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent">
                            Retour
                        </AlertDialogCancel>
                        <AlertDialogAction
                            disabled={isWorking}
                            onClick={(e) => {
                                e.preventDefault() // garder la fenêtre ouverte pendant l'appel
                                void confirmPending()
                            }}
                            className="bg-red-600 text-white hover:bg-red-700"
                        >
                            {isWorking && <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />}
                            {pending?.kind === "deleteClosure" ? "Supprimer la fermeture" : "Annuler la réservation"}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    )
}
