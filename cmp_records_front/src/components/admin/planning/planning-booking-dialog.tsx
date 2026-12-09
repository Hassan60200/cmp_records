"use client"

import { useId, useMemo, useState } from "react"
import type React from "react"
import { AlertCircle, AlertTriangle, Loader2, Plus, UserPlus } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { CustomerFormDialog } from "@/components/admin/customer-form-dialog"
import { CustomerSearch, userDisplayName } from "@/components/admin/planning/customer-search"
import type { PlanningSelection } from "@/components/admin/planning/planning-calendar"
import type { PlanningActionResult } from "@/hooks/useAdminPlanning"
import { useAdminServices } from "@/hooks/useAdminServices"
import { useAdminUsers } from "@/hooks/useAdminUsers"
import { formatHourlyPrice } from "@/lib/money"
import { isoDayOfWeek, studioNowWallClock } from "@/lib/planning"
import type { NewStudioBooking } from "@/lib/planning"
import { minDurationProblem } from "@/lib/services"
import { MINUTES_PER_DAY, formatTimeLabel, formatWallDateTime, fromMinutes, toMinutes } from "@/lib/studio-availability"
import type { OpeningDay } from "@/lib/studio-availability"

interface PlanningBookingDialogProps {
    draft: PlanningSelection | null
    openingDays: OpeningDay[]
    slotMinutes: number
    onClose: () => void
    onCreate: (input: NewStudioBooking) => Promise<PlanningActionResult>
}

const fieldClassName = "border-gray-600 bg-gray-800/50 text-white focus:border-yellow-400 focus-visible:ring-yellow-400"
const selectClassName =
    "w-full rounded-md border border-gray-600 bg-gray-800/50 px-3 py-2 text-white focus:border-yellow-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-yellow-400"

const snap = (minutes: number, step: number): number => Math.round(minutes / step) * step

/** Saisie manuelle d'une réservation par le studio (POST /admin/bookings), confirmée d'emblée. */
export function PlanningBookingDialog(props: PlanningBookingDialogProps) {
    return (
        <Dialog open={props.draft !== null} onOpenChange={(open) => !open && props.onClose()}>
            {props.draft && <BookingForm key={`${props.draft.date}-${props.draft.startMinutes}`} {...props} draft={props.draft} />}
        </Dialog>
    )
}

function initialTimes(draft: PlanningSelection, openingDays: OpeningDay[], step: number): { start: number; end: number } {
    if (!draft.allDay) {
        const start = Math.min(snap(draft.startMinutes, step), MINUTES_PER_DAY - step)
        return { start, end: Math.max(start + step, Math.min(MINUTES_PER_DAY, snap(draft.endMinutes, step))) }
    }
    // Journée entière (vue mois) : début à l'ouverture du jour, une heure par défaut
    const day = openingDays.find((d) => d.dayOfWeek === isoDayOfWeek(draft.date))
    const start = day?.open ? toMinutes(day.opensAt) : 10 * 60
    return { start, end: Math.min(MINUTES_PER_DAY, start + 60) }
}

function BookingForm({ draft, openingDays, slotMinutes, onClose, onCreate }: PlanningBookingDialogProps & { draft: PlanningSelection }) {
    const id = useId()
    const users = useAdminUsers()
    const services = useAdminServices()
    const activeServices = useMemo(() => services.services.filter((s) => s.active), [services.services])

    const initial = initialTimes(draft, openingDays, slotMinutes)
    // Id plutôt que l'objet : un compte créé ou désigné par un 409 est choisi dès qu'il figure dans la liste (rechargée)
    const [customerId, setCustomerId] = useState<number | null>(null)
    const customer = users.users.find((u) => u.id === customerId) ?? null
    const [isCustomerFormOpen, setIsCustomerFormOpen] = useState(false)
    const [customerNotice, setCustomerNotice] = useState<string | null>(null)
    const [serviceSlug, setServiceSlug] = useState("")
    const [date, setDate] = useState(draft.date)
    const [start, setStart] = useState(initial.start)
    const [end, setEnd] = useState(initial.end)
    const [override, setOverride] = useState(false)
    const [isSubmitting, setIsSubmitting] = useState(false)
    const [error, setError] = useState<string | null>(null)

    const startOptions = useMemo(() => {
        const list: number[] = []
        for (let m = 0; m < MINUTES_PER_DAY; m += slotMinutes) list.push(m)
        return list
    }, [slotMinutes])
    const endOptions = startOptions.map((m) => m + slotMinutes).filter((m) => m > start)

    const service = activeServices.find((s) => s.slug === serviceSlug) ?? null
    const duration = end - start
    const durationProblem = service ? minDurationProblem(service, duration) : null

    // Aides non bloquantes : le back reste la référence (400 / 409 expliqués après l'envoi)
    const openingDay = date ? openingDays.find((d) => d.dayOfWeek === isoDayOfWeek(date)) : undefined
    const outsideHours =
        openingDay !== undefined &&
        (!openingDay.open || start < toMinutes(openingDay.opensAt) || end > toMinutes(openingDay.closesAt))
    const startAt = date ? formatWallDateTime(date, start) : ""
    const isPast = startAt !== "" && startAt.slice(0, 16) < studioNowWallClock().slice(0, 16)

    const canSubmit = customer !== null && service !== null && date !== "" && end > start && !isSubmitting

    const submit = async (e: React.FormEvent) => {
        e.preventDefault()
        if (!canSubmit || !customer || !service) return
        setIsSubmitting(true)
        setError(null)
        const result = await onCreate({
            customerId: customer.id,
            service: service.slug,
            startAt,
            endAt: formatWallDateTime(date, end),
            override,
        })
        setIsSubmitting(false)
        if (result.ok) onClose()
        else setError(result.message)
    }

    return (
        <DialogContent className="max-h-[90vh] overflow-y-auto border-gray-700 bg-gray-900 text-white sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Ajouter une réservation</DialogTitle>
                <DialogDescription className="text-gray-400">
                    Saisie par le studio : la séance est confirmée tout de suite et le client reçoit l&apos;e-mail de
                    confirmation. Un acompte éventuel est à régler au studio.
                </DialogDescription>
            </DialogHeader>

            <form id={`${id}-form`} onSubmit={submit} className="space-y-4">
                <CustomerSearch
                    users={users.users}
                    isLoading={users.isLoading}
                    error={users.error}
                    selectedId={customerId}
                    onSelect={(user) => {
                        setCustomerId(user.id)
                        setCustomerNotice(null)
                        setError(null)
                    }}
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setIsCustomerFormOpen(true)}
                    className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                >
                    <UserPlus className="h-4 w-4" aria-hidden="true" />
                    Créer un nouveau client
                </Button>
                <div aria-live="polite" className="space-y-1 text-sm text-gray-300">
                    <p>
                        {customer ? (
                            <>
                                Client choisi : <span className="font-semibold text-white">{userDisplayName(customer)}</span> ({customer.email})
                            </>
                        ) : customerId !== null ? (
                            "Chargement du client choisi…"
                        ) : (
                            "Aucun client choisi."
                        )}
                    </p>
                    {customerNotice && <p className="text-xs text-gray-400">{customerNotice}</p>}
                </div>

                <div className="space-y-2">
                    <Label htmlFor={`${id}-service`} className="text-gray-300">
                        Service *
                    </Label>
                    <select
                        id={`${id}-service`}
                        required
                        value={serviceSlug}
                        onChange={(e) => setServiceSlug(e.target.value)}
                        className={selectClassName}
                        aria-describedby={services.error ? `${id}-service-error` : undefined}
                    >
                        <option value="">{services.isLoading ? "Chargement des services…" : "Choisir un service"}</option>
                        {activeServices.map((s) => (
                            <option key={s.id} value={s.slug}>
                                {s.name} ({formatHourlyPrice(s.hourlyPriceCents)})
                            </option>
                        ))}
                    </select>
                    {services.error && (
                        <p id={`${id}-service-error`} role="alert" className="text-sm text-red-300">
                            {services.error}
                        </p>
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-date`} className="text-gray-300">
                            Date *
                        </Label>
                        <Input
                            id={`${id}-date`}
                            type="date"
                            required
                            value={date}
                            onChange={(e) => setDate(e.target.value)}
                            className={fieldClassName}
                        />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-start`} className="text-gray-300">
                            Début *
                        </Label>
                        <select
                            id={`${id}-start`}
                            value={start}
                            onChange={(e) => {
                                const next = Number(e.target.value)
                                setStart(next)
                                // Garder la durée si possible
                                if (end <= next) setEnd(Math.min(MINUTES_PER_DAY, next + Math.max(duration, slotMinutes)))
                            }}
                            className={selectClassName}
                        >
                            {startOptions.map((m) => (
                                <option key={m} value={m}>
                                    {fromMinutes(m)}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-end`} className="text-gray-300">
                            Fin *
                        </Label>
                        <select
                            id={`${id}-end`}
                            value={end}
                            onChange={(e) => setEnd(Number(e.target.value))}
                            className={selectClassName}
                        >
                            {endOptions.map((m) => (
                                <option key={m} value={m}>
                                    {formatTimeLabel(fromMinutes(m))}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="flex items-start gap-3">
                    <input
                        id={`${id}-override`}
                        type="checkbox"
                        checked={override}
                        onChange={(e) => setOverride(e.target.checked)}
                        aria-describedby={`${id}-override-help`}
                        className="mt-1 h-4 w-4 accent-yellow-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-400"
                    />
                    <div>
                        <Label htmlFor={`${id}-override`} className="text-gray-200">
                            Hors horaires
                        </Label>
                        <p id={`${id}-override-help`} className="text-xs text-gray-400">
                            Autorise une séance en dehors des horaires d&apos;ouverture de la semaine type (ou un jour
                            habituellement fermé). Les fermetures exceptionnelles et les chevauchements restent refusés.
                        </p>
                    </div>
                </div>

                <ul className="space-y-1 text-sm" aria-live="polite">
                    {outsideHours && !override && openingDay && (
                        <li className="flex items-start gap-2 text-yellow-300">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            {openingDay.open
                                ? `En dehors des horaires du ${openingDay.day} (${openingDay.opensAt} – ${formatTimeLabel(openingDay.closesAt)}) : cochez « Hors horaires ».`
                                : `Le studio est habituellement fermé le ${openingDay.day} : cochez « Hors horaires ».`}
                        </li>
                    )}
                    {durationProblem && (
                        <li className="flex items-start gap-2 text-yellow-300">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            {durationProblem}
                        </li>
                    )}
                    {isPast && (
                        <li className="flex items-start gap-2 text-yellow-300">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            Ce créneau est déjà passé : le studio ne peut pas l&apos;enregistrer.
                        </li>
                    )}
                </ul>

                {error && (
                    <p role="alert" className="flex items-start gap-2 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                        <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        {error}
                    </p>
                )}
            </form>

            {/* Dialogue imbriqué : Échap et le clic à l'extérieur ne ferment que lui */}
            <CustomerFormDialog
                open={isCustomerFormOpen}
                onOpenChange={setIsCustomerFormOpen}
                onCreate={users.createCustomer}
                onCreated={(result) => {
                    setIsCustomerFormOpen(false)
                    setCustomerId(result.user.id)
                    setError(null)
                    setCustomerNotice(
                        result.invitationSent
                            ? `Compte créé : ${result.user.email} recevra un e-mail pour choisir son mot de passe.`
                            : "Compte créé, mais l'e-mail d'invitation n'est pas parti : renvoyez-le depuis la page Utilisateurs.",
                    )
                }}
                existingAccountAction={{
                    label: "Choisir ce compte existant",
                    onSelect: (id) => {
                        setIsCustomerFormOpen(false)
                        setCustomerId(id)
                        setError(null)
                        setCustomerNotice("Compte existant choisi pour cette adresse e-mail.")
                        if (!users.users.some((u) => u.id === id)) users.reloadSilently()
                    },
                }}
            />

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onClick={onClose}
                    disabled={isSubmitting}
                    className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-white"
                >
                    Fermer
                </Button>
                <Button
                    type="submit"
                    form={`${id}-form`}
                    disabled={!canSubmit}
                    className="bg-yellow-400 text-black hover:bg-yellow-500"
                >
                    {isSubmitting ? (
                        <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                    ) : (
                        <Plus className="mr-2 h-4 w-4" aria-hidden="true" />
                    )}
                    Enregistrer la réservation
                </Button>
            </DialogFooter>
        </DialogContent>
    )
}
