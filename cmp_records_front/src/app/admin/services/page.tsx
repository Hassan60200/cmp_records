"use client"

import { useState } from "react"
import { AlertCircle, CheckCircle, Loader2, Pencil, Plus, Trash2 } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Switch } from "@/components/ui/switch"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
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
import { ServiceForm } from "@/components/admin/service-form"
import { ServiceIcon } from "@/components/services/service-icon"
import { useAdminServices } from "@/hooks/useAdminServices"
import type { AdminService } from "@/hooks/useAdminServices"
import { formatHourlyPrice } from "@/lib/money"
import { safeHexColor } from "@/lib/color"
import { formatMinutes } from "@/lib/services"
import { cn } from "@/lib/utils"

type Notice = { type: "success" | "error"; text: string }
// Formulaire ouvert : création (service null) ou modification
type Editing = { service: AdminService | null } | null

export default function AdminServicesPage() {
    const { services, isLoading, error, refresh, createService, updateService, removeService } = useAdminServices()
    const [editing, setEditing] = useState<Editing>(null)
    const [toRemove, setToRemove] = useState<AdminService | null>(null)
    const [isRemoving, setIsRemoving] = useState(false)
    const [removeError, setRemoveError] = useState<string | null>(null)
    const [togglingId, setTogglingId] = useState<string | null>(null)
    const [notice, setNotice] = useState<Notice | null>(null)

    const toggleActive = async (service: AdminService, active: boolean) => {
        setNotice(null)
        setTogglingId(service.id)
        const result = await updateService(service.id, { active })
        setTogglingId(null)
        setNotice(
            result.ok
                ? {
                      type: "success",
                      text: active
                          ? `« ${service.name} » est de nouveau proposé à la réservation.`
                          : `« ${service.name} » n'est plus proposé à la réservation.`,
                  }
                : { type: "error", text: result.message },
        )
    }

    const openRemoveDialog = (service: AdminService) => {
        setNotice(null)
        setRemoveError(null)
        setToRemove(service)
    }

    const confirmRemove = async () => {
        if (!toRemove) return
        setIsRemoving(true)
        setRemoveError(null)
        const result = await removeService(toRemove.id)
        setIsRemoving(false)
        if (result.ok) {
            setToRemove(null)
            setNotice({ type: "success", text: result.message ?? "Service supprimé." })
        } else {
            setRemoveError(result.message)
        }
    }

    const closeForm = () => setEditing(null)
    const formDone = () => {
        setNotice({
            type: "success",
            text: editing?.service ? `Service « ${editing.service.name} » enregistré.` : "Service créé.",
        })
        setEditing(null)
    }

    if (error) {
        return (
            <div className="flex items-center justify-center p-4 py-16">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardContent className="p-8 text-center text-white" role="alert">
                        <AlertCircle className="h-12 w-12 text-red-500 mb-4 mx-auto" aria-hidden="true" />
                        <h2 className="text-lg font-semibold">Erreur de chargement</h2>
                        <p className="text-sm text-gray-400 mt-2">{error}</p>
                        <Button
                            variant="outline"
                            className="mt-6 border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                            onClick={() => void refresh()}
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
            <div className="flex items-center justify-center p-4 py-16">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardContent className="p-8 text-center text-white" role="status">
                        <div className="animate-spin h-12 w-12 border-4 border-yellow-400 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <h2 className="text-lg font-semibold">Chargement des services...</h2>
                    </CardContent>
                </Card>
            </div>
        )
    }

    const activeCount = services.filter((s) => s.active).length

    return (
        <div className="space-y-6 p-4 md:p-6">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-gray-400">
                    Services proposés à la réservation, tarifs horaires TTC et durées minimales. Un changement de tarif ne
                    s&apos;applique qu&apos;aux nouvelles réservations : le prix des réservations existantes est figé.
                </p>
                <Button
                    onClick={() => {
                        setNotice(null)
                        setEditing({ service: null })
                    }}
                    className="shrink-0 bg-yellow-400 text-black hover:bg-yellow-500"
                >
                    <Plus className="h-4 w-4" aria-hidden="true" />
                    Nouveau service
                </Button>
            </div>

            <div aria-live="polite">
                {notice && (
                    <div
                        role={notice.type === "error" ? "alert" : "status"}
                        className={cn(
                            "p-4 rounded-lg border flex items-center",
                            notice.type === "success"
                                ? "bg-green-900/50 border-green-700 text-green-200"
                                : "bg-red-900/50 border-red-700 text-red-200",
                        )}
                    >
                        {notice.type === "success" ? (
                            <CheckCircle className="h-5 w-5 mr-2 shrink-0" aria-hidden="true" />
                        ) : (
                            <AlertCircle className="h-5 w-5 mr-2 shrink-0" aria-hidden="true" />
                        )}
                        {notice.text}
                    </div>
                )}
            </div>

            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Services</CardTitle>
                    <CardDescription className="text-gray-400">
                        {services.length} service{services.length > 1 ? "s" : ""}, dont {activeCount} proposé
                        {activeCount > 1 ? "s" : ""} à la réservation
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="rounded-lg border border-gray-700 overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Ordre</TableHead>
                                    <TableHead className="text-gray-300">Service</TableHead>
                                    <TableHead className="text-gray-300">Slug</TableHead>
                                    <TableHead className="text-gray-300">Prix horaire TTC</TableHead>
                                    <TableHead className="text-gray-300">Durée minimale</TableHead>
                                    <TableHead className="text-gray-300">Statut</TableHead>
                                    <TableHead className="text-gray-300">Réservations</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {services.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={8} className="text-center text-gray-400 py-6">
                                            Aucun service pour le moment.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    services.map((service) => (
                                        <TableRow
                                            key={service.id}
                                            className={cn("border-gray-700 hover:bg-gray-800/50", !service.active && "opacity-70")}
                                        >
                                            <TableCell className="text-gray-300">{service.displayOrder}</TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2 font-medium text-white">
                                                    <ServiceIcon slug={service.slug} className="h-4 w-4 text-yellow-400" />
                                                    {service.name}
                                                    <span
                                                        aria-hidden="true"
                                                        className="h-3 w-3 shrink-0 rounded-full border border-gray-600"
                                                        style={{ backgroundColor: safeHexColor(service.color) }}
                                                    />
                                                    <span className="sr-only">couleur {safeHexColor(service.color)}</span>
                                                </div>
                                                {service.description && (
                                                    <p className="mt-1 max-w-xs truncate text-xs text-gray-400" title={service.description}>
                                                        {service.description}
                                                    </p>
                                                )}
                                            </TableCell>
                                            <TableCell className="font-mono text-sm text-gray-400">{service.slug}</TableCell>
                                            <TableCell
                                                className={cn(
                                                    "whitespace-nowrap",
                                                    service.hourlyPriceCents === null ? "italic text-gray-500" : "text-gray-200",
                                                )}
                                            >
                                                {formatHourlyPrice(service.hourlyPriceCents)}
                                            </TableCell>
                                            <TableCell className="text-gray-300">{formatMinutes(service.minDurationMinutes)}</TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    <Switch
                                                        checked={service.active}
                                                        disabled={togglingId === service.id}
                                                        onCheckedChange={(checked) => void toggleActive(service, checked)}
                                                        aria-label={`${service.name} proposé à la réservation`}
                                                        className="data-[state=checked]:bg-yellow-400 data-[state=unchecked]:bg-gray-600"
                                                    />
                                                    <Badge
                                                        className={
                                                            service.active
                                                                ? "bg-green-900/50 text-green-300 border-green-700"
                                                                : "bg-gray-800 text-gray-400 border-gray-600"
                                                        }
                                                    >
                                                        {service.active ? "Actif" : "Inactif"}
                                                    </Badge>
                                                    {togglingId === service.id && (
                                                        <Loader2 className="h-4 w-4 animate-spin text-yellow-400" aria-label="Mise à jour en cours" />
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-gray-300">{service.bookingsCount}</TableCell>
                                            <TableCell>
                                                <div className="flex gap-2">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            setNotice(null)
                                                            setEditing({ service })
                                                        }}
                                                        aria-label={`Modifier le service ${service.name}`}
                                                        className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                                                    >
                                                        <Pencil className="h-3 w-3" aria-hidden="true" />
                                                        Modifier
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => openRemoveDialog(service)}
                                                        aria-label={`Supprimer le service ${service.name}`}
                                                        className="border-red-600 bg-transparent text-red-400 hover:bg-red-900/50 hover:text-red-300"
                                                    >
                                                        <Trash2 className="h-3 w-3" aria-hidden="true" />
                                                        Supprimer
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Création / modification */}
            <Dialog open={editing !== null} onOpenChange={(open) => !open && closeForm()}>
                <DialogContent className="bg-gray-900 border-gray-700 text-white max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{editing?.service ? `Modifier « ${editing.service.name} »` : "Nouveau service"}</DialogTitle>
                        <DialogDescription className="text-gray-400">
                            {editing?.service
                                ? "Un nouveau tarif ou une nouvelle durée minimale ne s'applique qu'aux réservations à venir."
                                : "Le service sera proposé à la réservation s'il est actif."}
                        </DialogDescription>
                    </DialogHeader>
                    {editing && (
                        <ServiceForm
                            key={editing.service?.id ?? "new"}
                            service={editing.service}
                            onCreate={createService}
                            onUpdate={updateService}
                            onDone={formDone}
                            onCancel={closeForm}
                        />
                    )}
                </DialogContent>
            </Dialog>

            {/* Suppression (ou désactivation si le service a déjà été réservé) */}
            <AlertDialog open={toRemove !== null} onOpenChange={(open) => !open && !isRemoving && setToRemove(null)}>
                <AlertDialogContent className="bg-gray-900 border-gray-700 text-white">
                    <AlertDialogHeader>
                        <AlertDialogTitle>Supprimer le service « {toRemove?.name} » ?</AlertDialogTitle>
                        <AlertDialogDescription className="text-gray-400">
                            Le service est supprimé s&apos;il n&apos;a jamais été réservé, sinon il est désactivé : il
                            n&apos;est plus proposé à la réservation mais reste visible dans les réservations existantes
                            et les statistiques.
                            {toRemove && toRemove.bookingsCount > 0 && (
                                <>
                                    {" "}
                                    Ce service compte {toRemove.bookingsCount} réservation
                                    {toRemove.bookingsCount > 1 ? "s" : ""} : il sera désactivé.
                                </>
                            )}
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    {removeError && (
                        <p role="alert" className="flex items-start gap-2 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            {removeError}
                        </p>
                    )}
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={isRemoving} className="border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent">
                            Retour
                        </AlertDialogCancel>
                        <AlertDialogAction
                            disabled={isRemoving}
                            onClick={(e) => {
                                e.preventDefault() // garder la fenêtre ouverte pendant l'appel
                                void confirmRemove()
                            }}
                            className="bg-red-600 text-white hover:bg-red-700"
                        >
                            {isRemoving && <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />}
                            {toRemove && toRemove.bookingsCount > 0 ? "Désactiver le service" : "Supprimer le service"}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    )
}
