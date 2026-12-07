"use client"

import { useState } from "react"
import { AlertCircle, CheckCircle, Edit, Loader2, Phone, Save, User, X } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { useAuth } from "@/hooks/useAuth"
import type { ProfileUpdate } from "@/hooks/useAuth"
import { useUserBookings } from "@/hooks/useUserBookings"

type FieldErrors = Partial<Record<keyof ProfileUpdate, string>>

// Message d'erreur affiché sous un champ
function FieldError({ id, message }: { id: string; message?: string }) {
    if (!message) return null
    return (
        <p id={id} className="text-xs text-red-400">
            {message}
        </p>
    )
}

const inputClass =
    "bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"

/** Informations personnelles du client connecté (PATCH /api/user/{id} via useAuth().updateProfile). */
export function AccountProfile() {
    const { user, getDisplayName, getRoleDisplayName, updateProfile } = useAuth()
    const { bookings, upcomingCount, isLoading: bookingsLoading } = useUserBookings(user?.id)
    const [isEditing, setIsEditing] = useState(false)
    const [isSaving, setIsSaving] = useState(false)
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)
    const [editForm, setEditForm] = useState<ProfileUpdate>({ firstName: "", lastName: "", cellPhone: "" })
    const [fieldErrors, setFieldErrors] = useState<FieldErrors>({})

    // AccountShell n'affiche cette page qu'une fois l'utilisateur connu
    if (!user) return null

    // Le formulaire part des valeurs actuelles du profil à chaque ouverture
    const startEditing = () => {
        setEditForm({
            firstName: user.firstName ?? "",
            lastName: user.lastName ?? "",
            cellPhone: user.cellPhone ?? "",
        })
        setFieldErrors({})
        setMessage(null)
        setIsEditing(true)
    }

    const cancelEditing = () => {
        setFieldErrors({})
        setIsEditing(false)
    }

    const handleSave = async () => {
        setIsSaving(true)
        setMessage(null)
        setFieldErrors({})

        const result = await updateProfile(editForm)

        if (result.ok) {
            setIsEditing(false)
            setMessage({ type: "success", text: "Profil mis à jour." })
        } else {
            setFieldErrors(result.errors)
            setMessage({ type: "error", text: result.message })
        }
        setIsSaving(false)
    }

    const describedBy = (field: keyof ProfileUpdate, hint?: string) =>
        [fieldErrors[field] ? `${field}-error` : null, hint].filter(Boolean).join(" ") || undefined

    return (
        <div className="space-y-6">
            <div className="flex items-center gap-4">
                <div className="flex h-16 w-16 items-center justify-center rounded-full bg-yellow-400/20">
                    <User className="h-8 w-8 text-yellow-400" aria-hidden="true" />
                </div>
                <div>
                    <h1 className="text-3xl font-bold text-white">Mon profil</h1>
                    <div className="mt-1 flex flex-wrap items-center gap-3">
                        <p className="text-gray-300">{getDisplayName()}</p>
                        <Badge className="border-yellow-400/30 bg-yellow-400/20 text-yellow-400">
                            {getRoleDisplayName()}
                        </Badge>
                    </div>
                </div>
            </div>

            {message && (
                <div
                    role={message.type === "success" ? "status" : "alert"}
                    className={`flex items-center rounded-lg border p-4 ${
                        message.type === "success"
                            ? "border-green-700 bg-green-900/50 text-green-200"
                            : "border-red-700 bg-red-900/50 text-red-200"
                    }`}
                >
                    {message.type === "success" ? (
                        <CheckCircle className="mr-2 h-5 w-5" aria-hidden="true" />
                    ) : (
                        <AlertCircle className="mr-2 h-5 w-5" aria-hidden="true" />
                    )}
                    {message.text}
                </div>
            )}

            <Card className="border-gray-700 bg-gray-900/50">
                <CardHeader>
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <CardTitle className="text-white">Informations personnelles</CardTitle>
                            <CardDescription className="text-gray-400">Gérez vos informations de profil</CardDescription>
                        </div>
                        {!isEditing ? (
                            <Button onClick={startEditing} className="bg-yellow-400 text-black hover:bg-yellow-500">
                                <Edit className="mr-2 h-4 w-4" aria-hidden="true" />
                                Modifier
                            </Button>
                        ) : (
                            <div className="flex gap-2">
                                <Button
                                    onClick={() => void handleSave()}
                                    disabled={isSaving}
                                    className="bg-green-600 text-white hover:bg-green-700"
                                >
                                    {isSaving ? (
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                                    ) : (
                                        <Save className="mr-2 h-4 w-4" aria-hidden="true" />
                                    )}
                                    Sauvegarder
                                </Button>
                                <Button
                                    onClick={cancelEditing}
                                    disabled={isSaving}
                                    variant="outline"
                                    className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800"
                                >
                                    <X className="mr-2 h-4 w-4" aria-hidden="true" />
                                    Annuler
                                </Button>
                            </div>
                        )}
                    </div>
                </CardHeader>
                <CardContent className="space-y-6">
                    <div className="grid gap-6 md:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="firstName" className="text-gray-300">
                                Prénom
                            </Label>
                            <Input
                                id="firstName"
                                value={isEditing ? editForm.firstName : user.firstName || ""}
                                onChange={(e) => setEditForm({ ...editForm, firstName: e.target.value })}
                                disabled={!isEditing}
                                aria-invalid={fieldErrors.firstName ? true : undefined}
                                aria-describedby={describedBy("firstName")}
                                className={inputClass}
                                placeholder="Votre prénom"
                                autoComplete="given-name"
                            />
                            <FieldError id="firstName-error" message={fieldErrors.firstName} />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="lastName" className="text-gray-300">
                                Nom
                            </Label>
                            <Input
                                id="lastName"
                                value={isEditing ? editForm.lastName : user.lastName || ""}
                                onChange={(e) => setEditForm({ ...editForm, lastName: e.target.value })}
                                disabled={!isEditing}
                                aria-invalid={fieldErrors.lastName ? true : undefined}
                                aria-describedby={describedBy("lastName")}
                                className={inputClass}
                                placeholder="Votre nom"
                                autoComplete="family-name"
                            />
                            <FieldError id="lastName-error" message={fieldErrors.lastName} />
                        </div>
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="email" className="text-gray-300">
                            Email
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            value={user.email}
                            disabled
                            aria-describedby="email-hint"
                            className={inputClass}
                        />
                        <p id="email-hint" className="text-xs text-gray-500">
                            L&apos;email ne peut pas être modifié
                        </p>
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="cellPhone" className="text-gray-300">
                            Téléphone
                        </Label>
                        <div className="relative">
                            <Phone
                                className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 transform text-gray-400"
                                aria-hidden="true"
                            />
                            <Input
                                id="cellPhone"
                                type="tel"
                                value={isEditing ? editForm.cellPhone : user.cellPhone || ""}
                                onChange={(e) => setEditForm({ ...editForm, cellPhone: e.target.value })}
                                disabled={!isEditing}
                                aria-invalid={fieldErrors.cellPhone ? true : undefined}
                                aria-describedby={describedBy("cellPhone", "cellPhone-hint")}
                                className={`${inputClass} pl-10`}
                                placeholder="Ex: 06 12 34 56 78"
                                maxLength={20}
                                autoComplete="tel"
                            />
                        </div>
                        <FieldError id="cellPhone-error" message={fieldErrors.cellPhone} />
                        <p id="cellPhone-hint" className="text-xs text-gray-500">
                            10 chiffres commençant par 0 (espaces, points, tirets et +33 acceptés)
                        </p>
                    </div>

                    {/* Statistiques */}
                    <dl className="flex justify-around gap-4 border-t border-gray-700 pt-4">
                        <div className="flex flex-col-reverse text-center">
                            <dt className="text-sm text-gray-400">Réservations</dt>
                            <dd className="text-2xl font-bold text-yellow-400">
                                {bookingsLoading ? "…" : bookings.length}
                            </dd>
                        </div>
                        <div className="flex flex-col-reverse text-center">
                            <dt className="text-sm text-gray-400">À venir</dt>
                            <dd className="text-2xl font-bold text-yellow-400">
                                {bookingsLoading ? "…" : upcomingCount}
                            </dd>
                        </div>
                        <div className="flex flex-col-reverse text-center">
                            <dt className="text-sm text-gray-400">ID Utilisateur</dt>
                            <dd className="text-2xl font-bold text-yellow-400">#{user.id}</dd>
                        </div>
                    </dl>
                </CardContent>
            </Card>
        </div>
    )
}
