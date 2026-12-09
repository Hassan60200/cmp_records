"use client"

import { CalendarPlus, CalendarX } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import type { PlanningSelection } from "@/components/admin/planning/planning-calendar"
import { formatLongDate } from "@/lib/planning"
import { formatTimeLabel, fromMinutes } from "@/lib/studio-availability"

interface PlanningSelectionMenuProps {
    selection: PlanningSelection | null
    onClose: () => void
    onAddBooking: (selection: PlanningSelection) => void
    onAddClosure: (selection: PlanningSelection) => void
}

export function describeSelection(selection: PlanningSelection): string {
    if (selection.allDay) {
        return selection.lastDate === selection.date
            ? formatLongDate(selection.date)
            : `du ${formatLongDate(selection.date)} au ${formatLongDate(selection.lastDate)}`
    }
    return `${formatLongDate(selection.date)}, de ${fromMinutes(selection.startMinutes)} à ${formatTimeLabel(fromMinutes(selection.endMinutes))}`
}

/** Choix après la sélection d'une plage vide du calendrier : ajouter une réservation ou une fermeture. */
export function PlanningSelectionMenu({ selection, onClose, onAddBooking, onAddClosure }: PlanningSelectionMenuProps) {
    return (
        <Dialog open={selection !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="border-gray-700 bg-gray-900 text-white sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Plage sélectionnée</DialogTitle>
                    <DialogDescription className="text-gray-400">
                        {selection ? describeSelection(selection) : ""}
                    </DialogDescription>
                </DialogHeader>
                {selection && (
                    <div className="flex flex-col gap-2">
                        <Button
                            type="button"
                            onClick={() => onAddBooking(selection)}
                            className="justify-start bg-yellow-400 text-black hover:bg-yellow-500"
                        >
                            <CalendarPlus className="mr-2 h-4 w-4" aria-hidden="true" />
                            Ajouter une réservation
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onAddClosure(selection)}
                            className="justify-start border-gray-600 bg-transparent text-gray-200 hover:bg-gray-800 hover:text-white"
                        >
                            <CalendarX className="mr-2 h-4 w-4" aria-hidden="true" />
                            Ajouter une fermeture
                        </Button>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    )
}
