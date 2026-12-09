"use client"

import { useId, useState } from "react"
import type React from "react"
import { AlertCircle, Loader2, Plus } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { PlanningSelection } from "@/components/admin/planning/planning-calendar"
import type { ActionResult, NewClosure } from "@/hooks/useStudioSchedule"
import { CLOSURE_REASONS, CLOSURE_REASON_LABELS, formatWallDateTime } from "@/lib/studio-availability"
import type { ClosureReason } from "@/lib/studio-availability"

interface PlanningClosureDialogProps {
    draft: PlanningSelection | null
    slotMinutes: number
    onClose: () => void
    onCreate: (closure: NewClosure) => Promise<ActionResult>
}

const fieldClassName = "border-gray-600 bg-gray-800/50 text-white focus:border-yellow-400 focus-visible:ring-yellow-400"

// <input type="datetime-local"> : "YYYY-MM-DDTHH:mm" ; le back attend les secondes
const toInputDateTime = (wall: string): string => wall.slice(0, 16)
const withSeconds = (value: string): string => (value.length === 16 ? `${value}:00` : value)

/** Ajout d'une fermeture préremplie depuis la sélection (POST /admin/closures, même route que Disponibilités). */
export function PlanningClosureDialog(props: PlanningClosureDialogProps) {
    return (
        <Dialog open={props.draft !== null} onOpenChange={(open) => !open && props.onClose()}>
            {props.draft && <ClosureFormContent key={`${props.draft.date}-${props.draft.startMinutes}`} {...props} draft={props.draft} />}
        </Dialog>
    )
}

function ClosureFormContent({ draft, slotMinutes, onClose, onCreate }: PlanningClosureDialogProps & { draft: PlanningSelection }) {
    const id = useId()
    const [allDay, setAllDay] = useState(draft.allDay)
    const [startDate, setStartDate] = useState(draft.date)
    const [endDate, setEndDate] = useState(draft.lastDate)
    const [startAt, setStartAt] = useState(toInputDateTime(formatWallDateTime(draft.date, draft.allDay ? 0 : draft.startMinutes)))
    const [endAt, setEndAt] = useState(
        toInputDateTime(formatWallDateTime(draft.allDay ? draft.lastDate : draft.date, draft.allDay ? 24 * 60 : draft.endMinutes)),
    )
    const [reason, setReason] = useState<ClosureReason>("private_event")
    const [comment, setComment] = useState("")
    const [isSubmitting, setIsSubmitting] = useState(false)
    const [error, setError] = useState<string | null>(null)

    const isComplete = allDay ? startDate !== "" : startAt !== "" && endAt !== ""

    const submit = async (e: React.FormEvent) => {
        e.preventDefault()
        if (!isComplete) return
        setIsSubmitting(true)
        setError(null)
        const trimmed = comment.trim()
        const closure: NewClosure = allDay
            ? { allDay: true, startDate, ...(endDate ? { endDate } : {}), reason, ...(trimmed ? { comment: trimmed } : {}) }
            : { allDay: false, startAt: withSeconds(startAt), endAt: withSeconds(endAt), reason, ...(trimmed ? { comment: trimmed } : {}) }
        const result = await onCreate(closure)
        setIsSubmitting(false)
        if (result.ok) onClose()
        else setError(result.message)
    }

    return (
        <DialogContent className="max-h-[90vh] overflow-y-auto border-gray-700 bg-gray-900 text-white sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Ajouter une fermeture</DialogTitle>
                <DialogDescription className="text-gray-400">
                    Les réservations existantes ne sont pas annulées automatiquement : celles concernées sont signalées
                    après l&apos;ajout.
                </DialogDescription>
            </DialogHeader>

            <form id={`${id}-form`} onSubmit={submit} className="space-y-4">
                <div className="flex items-center gap-3">
                    <Switch
                        id={`${id}-all-day`}
                        checked={allDay}
                        onCheckedChange={setAllDay}
                        className="data-[state=checked]:bg-yellow-400"
                    />
                    <Label htmlFor={`${id}-all-day`} className="text-gray-300">
                        Journée(s) entière(s)
                    </Label>
                </div>

                {allDay ? (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor={`${id}-start-date`} className="text-gray-300">
                                Premier jour *
                            </Label>
                            <Input id={`${id}-start-date`} type="date" required value={startDate} onChange={(e) => setStartDate(e.target.value)} className={fieldClassName} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor={`${id}-end-date`} className="text-gray-300">
                                Dernier jour (inclus)
                            </Label>
                            <Input
                                id={`${id}-end-date`}
                                type="date"
                                min={startDate || undefined}
                                value={endDate}
                                onChange={(e) => setEndDate(e.target.value)}
                                className={fieldClassName}
                            />
                        </div>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor={`${id}-start-at`} className="text-gray-300">
                                Début *
                            </Label>
                            <Input
                                id={`${id}-start-at`}
                                type="datetime-local"
                                step={slotMinutes * 60}
                                required
                                value={startAt}
                                onChange={(e) => setStartAt(e.target.value)}
                                className={fieldClassName}
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor={`${id}-end-at`} className="text-gray-300">
                                Fin *
                            </Label>
                            <Input
                                id={`${id}-end-at`}
                                type="datetime-local"
                                step={slotMinutes * 60}
                                min={startAt || undefined}
                                required
                                value={endAt}
                                onChange={(e) => setEndAt(e.target.value)}
                                className={fieldClassName}
                            />
                        </div>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-reason`} className="text-gray-300">
                            Motif *
                        </Label>
                        <select
                            id={`${id}-reason`}
                            value={reason}
                            onChange={(e) => setReason(e.target.value as ClosureReason)}
                            className="w-full rounded-md border border-gray-600 bg-gray-800/50 px-3 py-2 text-white focus:border-yellow-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-yellow-400"
                        >
                            {CLOSURE_REASONS.map((r) => (
                                <option key={r} value={r}>
                                    {CLOSURE_REASON_LABELS[r]}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-comment`} className="text-gray-300">
                            Commentaire (interne)
                        </Label>
                        <Textarea
                            id={`${id}-comment`}
                            rows={1}
                            maxLength={255}
                            value={comment}
                            onChange={(e) => setComment(e.target.value)}
                            className={fieldClassName}
                        />
                    </div>
                </div>

                {error && (
                    <p role="alert" className="flex items-start gap-2 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                        <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        {error}
                    </p>
                )}
            </form>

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
                <Button type="submit" form={`${id}-form`} disabled={!isComplete || isSubmitting} className="bg-yellow-400 text-black hover:bg-yellow-500">
                    {isSubmitting ? <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" /> : <Plus className="mr-2 h-4 w-4" aria-hidden="true" />}
                    Ajouter la fermeture
                </Button>
            </DialogFooter>
        </DialogContent>
    )
}
