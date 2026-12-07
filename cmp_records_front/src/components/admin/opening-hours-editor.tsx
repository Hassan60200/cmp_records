"use client"

import { useState } from "react"
import type React from "react"
import { AlertCircle, CheckCircle, Loader2, Save } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Switch } from "@/components/ui/switch"
import { cn } from "@/lib/utils"
import { MINUTES_PER_DAY, formatTimeLabel, fromMinutes, toMinutes } from "@/lib/studio-availability"
import type { OpeningDay } from "@/lib/studio-availability"
import type { ActionResult } from "@/hooks/useStudioSchedule"

interface OpeningHoursEditorProps {
    days: OpeningDay[]
    slotMinutes: number
    onSave: (days: OpeningDay[]) => Promise<ActionResult>
}

const selectClassName =
    "rounded-md border border-gray-600 bg-gray-800/50 px-3 py-2 text-white focus:border-yellow-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 disabled:opacity-50"

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1)

/**
 * Semaine type du studio. Le brouillon local est initialisé à partir de `days` (horaires enregistrés) ; après un
 * enregistrement réussi, `days` reprend les valeurs du brouillon et le formulaire n'est plus « modifié ».
 */
export function OpeningHoursEditor({ days, slotMinutes, onSave }: OpeningHoursEditorProps) {
    const [draft, setDraft] = useState<OpeningDay[]>(days)
    const [isSaving, setIsSaving] = useState(false)
    const [feedback, setFeedback] = useState<{ type: "success" | "error"; message: string } | null>(null)

    const grid: string[] = []
    for (let m = 0; m <= MINUTES_PER_DAY; m += slotMinutes) grid.push(fromMinutes(m))

    const update = (dayOfWeek: number, patch: Partial<OpeningDay>) => {
        setFeedback(null)
        setDraft((prev) => prev.map((d) => (d.dayOfWeek === dayOfWeek ? { ...d, ...patch } : d)))
    }

    // Même règle que le back : fermeture strictement après l'ouverture (les heures restent stockées si le jour est fermé)
    const invalidDays = draft.filter((d) => toMinutes(d.closesAt) <= toMinutes(d.opensAt))
    const isDirty = JSON.stringify(draft) !== JSON.stringify(days)

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        if (invalidDays.length > 0) return
        setIsSaving(true)
        setFeedback(null)
        const result = await onSave(draft)
        setIsSaving(false)
        setFeedback(result.ok ? { type: "success", message: "Horaires enregistrés." } : { type: "error", message: result.message })
    }

    return (
        <Card className="bg-gray-900/50 border-gray-700">
            <CardHeader>
                <CardTitle className="text-white">Horaires d&apos;ouverture</CardTitle>
                <CardDescription className="text-gray-400">
                    Semaine type, heure de Paris, par tranches de {slotMinutes} minutes. Modifier les horaires ne touche pas
                    aux réservations existantes.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <ul className="divide-y divide-gray-800">
                        {draft.map((d) => {
                            const label = capitalize(d.day)
                            const isInvalid = invalidDays.includes(d)
                            return (
                                <li key={d.dayOfWeek} className="flex flex-wrap items-center gap-4 py-3">
                                    <span className="w-24 font-medium text-white">{label}</span>
                                    <div className="flex items-center gap-2">
                                        <Switch
                                            id={`open-${d.dayOfWeek}`}
                                            checked={d.open}
                                            onCheckedChange={(open) => update(d.dayOfWeek, { open })}
                                            className="data-[state=checked]:bg-yellow-400"
                                        />
                                        <label htmlFor={`open-${d.dayOfWeek}`} className="w-16 text-sm text-gray-300">
                                            {d.open ? "Ouvert" : "Fermé"}
                                        </label>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <select
                                            aria-label={`Ouverture du ${d.day}`}
                                            value={d.opensAt}
                                            disabled={!d.open}
                                            onChange={(e) => update(d.dayOfWeek, { opensAt: e.target.value })}
                                            className={selectClassName}
                                        >
                                            {grid.slice(0, -1).map((t) => (
                                                <option key={t} value={t}>
                                                    {t}
                                                </option>
                                            ))}
                                        </select>
                                        <span className="text-gray-400" aria-hidden="true">
                                            –
                                        </span>
                                        <select
                                            aria-label={`Fermeture du ${d.day}`}
                                            aria-invalid={isInvalid || undefined}
                                            value={d.closesAt}
                                            disabled={!d.open}
                                            onChange={(e) => update(d.dayOfWeek, { closesAt: e.target.value })}
                                            className={cn(selectClassName, isInvalid && d.open && "border-red-500")}
                                        >
                                            {grid.slice(1).map((t) => (
                                                <option key={t} value={t}>
                                                    {formatTimeLabel(t)}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    {isInvalid && (
                                        <span className="text-sm text-red-300">
                                            La fermeture doit être après l&apos;ouverture.
                                        </span>
                                    )}
                                </li>
                            )
                        })}
                    </ul>

                    {feedback && (
                        <p
                            role={feedback.type === "error" ? "alert" : "status"}
                            className={cn(
                                "flex items-center rounded-md border p-3 text-sm",
                                feedback.type === "error"
                                    ? "border-red-700 bg-red-900/50 text-red-200"
                                    : "border-green-700 bg-green-900/50 text-green-200",
                            )}
                        >
                            {feedback.type === "error" ? (
                                <AlertCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                            ) : (
                                <CheckCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                            )}
                            {feedback.message}
                        </p>
                    )}

                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={!isDirty || isSaving}
                            onClick={() => {
                                setDraft(days)
                                setFeedback(null)
                            }}
                            className="border-gray-600 text-gray-300 hover:bg-gray-800"
                        >
                            Annuler les modifications
                        </Button>
                        <Button
                            type="submit"
                            disabled={!isDirty || isSaving || invalidDays.length > 0}
                            className="bg-yellow-400 text-black hover:bg-yellow-500"
                        >
                            {isSaving ? (
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Save className="mr-2 h-4 w-4" aria-hidden="true" />
                            )}
                            Enregistrer les horaires
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    )
}
