"use client"

import { useState } from "react"
import type React from "react"
import { AlertCircle, Loader2, Plus } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import { CLOSURE_REASONS, CLOSURE_REASON_LABELS } from "@/lib/studio-availability"
import type { ClosureReason } from "@/lib/studio-availability"
import type { ActionResult, NewClosure } from "@/hooks/useStudioSchedule"

interface ClosureFormProps {
    slotMinutes: number
    onCreate: (closure: NewClosure) => Promise<ActionResult>
}

const fieldClassName = "bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400"

// <input type="datetime-local"> donne "YYYY-MM-DDTHH:mm" : le back attend "YYYY-MM-DDTHH:mm:ss" (heure du studio, sans fuseau)
const withSeconds = (value: string) => (value.length === 16 ? `${value}:00` : value)

/** Ajout d'une fermeture : journée(s) entière(s) (dernier jour inclus) ou période horaire. */
export function ClosureForm({ slotMinutes, onCreate }: ClosureFormProps) {
    const [allDay, setAllDay] = useState(true)
    const [startDate, setStartDate] = useState("")
    const [endDate, setEndDate] = useState("")
    const [startAt, setStartAt] = useState("")
    const [endAt, setEndAt] = useState("")
    const [reason, setReason] = useState<ClosureReason>("vacation")
    const [comment, setComment] = useState("")
    const [isSubmitting, setIsSubmitting] = useState(false)
    const [error, setError] = useState<string | null>(null)

    const isComplete = allDay ? startDate !== "" : startAt !== "" && endAt !== ""

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        if (!isComplete) return
        setIsSubmitting(true)
        setError(null)
        const trimmed = comment.trim()
        const closure: NewClosure = allDay
            ? { allDay: true, startDate, ...(endDate ? { endDate } : {}), reason, ...(trimmed ? { comment: trimmed } : {}) }
            : { allDay: false, startAt: withSeconds(startAt), endAt: withSeconds(endAt), reason, ...(trimmed ? { comment: trimmed } : {}) }
        // Erreurs de période (fin avant début, fermeture passée…) : message du back affiché tel quel
        const result = await onCreate(closure)
        setIsSubmitting(false)
        if (!result.ok) {
            setError(result.message)
            return
        }
        setStartDate("")
        setEndDate("")
        setStartAt("")
        setEndAt("")
        setComment("")
    }

    return (
        <Card className="bg-gray-900/50 border-gray-700">
            <CardHeader>
                <CardTitle className="text-white">Ajouter une fermeture</CardTitle>
                <CardDescription className="text-gray-400">
                    Congés, jour férié, maintenance… Les réservations existantes ne sont pas annulées automatiquement :
                    celles concernées s&apos;affichent après l&apos;ajout.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="flex items-center gap-3">
                        <Switch
                            id="closure-all-day"
                            checked={allDay}
                            onCheckedChange={(value) => {
                                setAllDay(value)
                                setError(null)
                            }}
                            className="data-[state=checked]:bg-yellow-400"
                        />
                        <Label htmlFor="closure-all-day" className="text-gray-300">
                            Journée(s) entière(s)
                        </Label>
                    </div>

                    {allDay ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="closure-start-date" className="text-gray-300">
                                    Premier jour *
                                </Label>
                                <Input
                                    id="closure-start-date"
                                    type="date"
                                    required
                                    value={startDate}
                                    onChange={(e) => setStartDate(e.target.value)}
                                    className={fieldClassName}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="closure-end-date" className="text-gray-300">
                                    Dernier jour (inclus, facultatif)
                                </Label>
                                <Input
                                    id="closure-end-date"
                                    type="date"
                                    min={startDate || undefined}
                                    value={endDate}
                                    onChange={(e) => setEndDate(e.target.value)}
                                    className={fieldClassName}
                                />
                            </div>
                        </div>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="closure-start-at" className="text-gray-300">
                                    Début *
                                </Label>
                                <Input
                                    id="closure-start-at"
                                    type="datetime-local"
                                    step={slotMinutes * 60}
                                    required
                                    value={startAt}
                                    onChange={(e) => setStartAt(e.target.value)}
                                    className={fieldClassName}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="closure-end-at" className="text-gray-300">
                                    Fin *
                                </Label>
                                <Input
                                    id="closure-end-at"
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

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="closure-reason" className="text-gray-300">
                                Motif *
                            </Label>
                            <select
                                id="closure-reason"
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
                            <Label htmlFor="closure-comment" className="text-gray-300">
                                Commentaire (interne)
                            </Label>
                            <Textarea
                                id="closure-comment"
                                rows={1}
                                maxLength={255}
                                value={comment}
                                onChange={(e) => setComment(e.target.value)}
                                className={fieldClassName}
                            />
                        </div>
                    </div>

                    {error && (
                        <p role="alert" className="flex items-center rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                            <AlertCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                            {error}
                        </p>
                    )}

                    <div className="flex justify-end">
                        <Button
                            type="submit"
                            disabled={!isComplete || isSubmitting}
                            className="bg-yellow-400 text-black hover:bg-yellow-500"
                        >
                            {isSubmitting ? (
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Plus className="mr-2 h-4 w-4" aria-hidden="true" />
                            )}
                            Ajouter la fermeture
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    )
}
