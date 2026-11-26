"use client"

import {useState} from "react"
import Link from "next/link"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Badge} from "@/components/ui/badge"
import {Table, TableBody, TableCell, TableHead, TableHeader, TableRow} from "@/components/ui/table"
import {Tabs, TabsContent, TabsList, TabsTrigger} from "@/components/ui/tabs"
import {
    User,
    Calendar,
    Edit,
    Save,
    X,
    Music,
    Mic,
    Headphones,
    Clock,
    CheckCircle,
    AlertCircle,
    Loader2,
    Phone,
} from "lucide-react"
import {useAuth} from "@/hooks/useAuth"
import type {ProfileUpdate} from "@/hooks/useAuth"
import {useUserBookings} from "@/hooks/useUserBookings"
import type {UserBooking} from "@/hooks/useUserBookings"
import {STATUS_BADGES, dateFormatter, shortDateFormatter, timeFormatter} from "@/lib/bookings"

const getServiceIcon = (service: UserBooking["service"]) => {
    switch (service) {
        case "RECORDING":
            return <Mic className="h-4 w-4"/>
        case "MIXING":
            return <Headphones className="h-4 w-4"/>
        default:
            return <Music className="h-4 w-4"/>
    }
}

type EditForm = ProfileUpdate
type FieldErrors = Partial<Record<keyof EditForm, string>>

// Message d'erreur affiché sous un champ
function FieldError({message}: { message?: string }) {
    if (!message) return null
    return <p className="text-xs text-red-400">{message}</p>
}

export default function ProfilePage() {
    const {
        user,
        isLoading: authLoading,
        getDisplayName,
        getRoleDisplayName,
        updateProfile,
    } = useAuth()
    const {bookings, upcomingCount, isLoading: bookingsLoading, error: bookingsError} = useUserBookings(user?.id)
    const [isEditing, setIsEditing] = useState(false)
    const [isSaving, setIsSaving] = useState(false)
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)
    const [editForm, setEditForm] = useState<EditForm>({firstName: "", lastName: "", cellPhone: ""})
    const [fieldErrors, setFieldErrors] = useState<FieldErrors>({})

    // Le formulaire part des valeurs actuelles du profil à chaque ouverture
    const clickEditProfile = () => {
        setEditForm({
            firstName: user?.firstName ?? "",
            lastName: user?.lastName ?? "",
            cellPhone: user?.cellPhone ?? "",
        })
        setFieldErrors({})
        setMessage(null)
        setIsEditing(true)
    }

    const cancelEditProfile = () => {
        setFieldErrors({})
        setIsEditing(false)
    }

    const handleSaveProfile = async () => {
        setIsSaving(true)
        setMessage(null)
        setFieldErrors({})

        const result = await updateProfile(editForm)

        if (result.ok) {
            setIsEditing(false)
            setMessage({type: "success", text: "Profil mis à jour."})
        } else {
            setFieldErrors(result.errors)
            setMessage({type: "error", text: result.message})
        }
        setIsSaving(false)
    }

    if (authLoading || !user) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center">
                <div className="flex items-center space-x-2">
                    <span>Vous devez être connecté pour accéder à votre profil.</span>
                    <Link href="/login">
                        <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                            Se connecter
                        </Button>
                    </Link>
                </div>
            </div>
        )
    }

    return (
        <div className="min-h-screen bg-black text-white">
            <div className="container mx-auto px-4 py-8">
                <div className="flex items-center justify-between mb-8">
                    <div className="flex items-center space-x-4">
                        <div className="w-16 h-16 bg-yellow-400/20 rounded-full flex items-center justify-center">
                            <User className="h-8 w-8 text-yellow-400"/>
                        </div>
                        <div>
                            <h1 className="text-3xl font-bold text-white">{getDisplayName()}</h1>
                            <div className="flex items-center space-x-4 mt-1">
                                <p className="text-gray-400">ID: {user.id}</p>
                                <Badge
                                    className="bg-yellow-400/20 text-yellow-400 border-yellow-400/30">{getRoleDisplayName()}</Badge>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Messages */}
                {message && (
                    <div
                        className={`mb-6 p-4 rounded-lg border ${
                            message.type === "success"
                                ? "bg-green-900/50 border-green-700 text-green-200"
                                : "bg-red-900/50 border-red-700 text-red-200"
                        }`}
                    >
                        <div className="flex items-center">
                            {message.type === "success" ? (
                                <CheckCircle className="h-5 w-5 mr-2"/>
                            ) : (
                                <AlertCircle className="h-5 w-5 mr-2"/>
                            )}
                            {message.text}
                        </div>
                    </div>
                )}

                {/* Tabs */}
                <Tabs defaultValue="profile" className="space-y-6">
                    <TabsList className="grid w-full grid-cols-2 bg-gray-900/50 border border-gray-700">
                        <TabsTrigger
                            value="profile"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <User className="mr-2 h-4 w-4"/>
                            Profil
                        </TabsTrigger>
                        <TabsTrigger
                            value="bookings"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <Calendar className="mr-2 h-4 w-4"/>
                            Réservations
                        </TabsTrigger>
                    </TabsList>

                    {/* Profil Tab */}
                    <TabsContent value="profile">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <div className="flex items-center justify-between">
                                    <div>
                                        <CardTitle className="text-white">Informations personnelles</CardTitle>
                                        <CardDescription className="text-gray-400">Gérez vos informations de
                                            profil</CardDescription>
                                    </div>
                                    {!isEditing ? (
                                        <Button onClick={clickEditProfile}
                                                className="bg-yellow-400 text-black hover:bg-yellow-500">
                                            <Edit className="mr-2 h-4 w-4"/>
                                            Modifier
                                        </Button>
                                    ) : (
                                        <div className="flex space-x-2">
                                            <Button
                                                onClick={handleSaveProfile}
                                                disabled={isSaving}
                                                className="bg-green-600 text-white hover:bg-green-700"
                                            >
                                                {isSaving ? (
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin"/>
                                                ) : (
                                                    <Save className="mr-2 h-4 w-4"/>
                                                )}
                                                Sauvegarder
                                            </Button>
                                            <Button
                                                onClick={cancelEditProfile}
                                                disabled={isSaving}
                                                variant="outline"
                                                className="border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent"
                                            >
                                                <X className="mr-2 h-4 w-4"/>
                                                Annuler
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="grid md:grid-cols-2 gap-6">
                                    <div className="space-y-2">
                                        <Label htmlFor="firstName" className="text-gray-300">
                                            Prénom
                                        </Label>
                                        <Input
                                            id="firstName"
                                            value={isEditing ? editForm.firstName : user.firstName || ""}
                                            onChange={(e) => setEditForm({...editForm, firstName: e.target.value})}
                                            disabled={!isEditing}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                            placeholder="Votre prénom"
                                        />
                                        <FieldError message={fieldErrors.firstName}/>
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="lastName" className="text-gray-300">
                                            Nom
                                        </Label>
                                        <Input
                                            id="lastName"
                                            value={isEditing ? editForm.lastName : user.lastName || ""}
                                            onChange={(e) => setEditForm({...editForm, lastName: e.target.value})}
                                            disabled={!isEditing}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                            placeholder="Votre nom"
                                        />
                                        <FieldError message={fieldErrors.lastName}/>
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
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                    />
                                    <p className="text-xs text-gray-500">L&apos;email ne peut pas être modifié</p>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="cellPhone" className="text-gray-300">
                                        Téléphone
                                    </Label>
                                    <div className="relative">
                                        <Phone
                                            className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400"/>
                                        <Input
                                            id="cellPhone"
                                            type="tel"
                                            value={isEditing ? editForm.cellPhone : user.cellPhone || ""}
                                            onChange={(e) => setEditForm({...editForm, cellPhone: e.target.value})}
                                            disabled={!isEditing}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50 pl-10"
                                            placeholder="Ex: 06 12 34 56 78"
                                            maxLength={20}
                                        />
                                    </div>
                                    <FieldError message={fieldErrors.cellPhone}/>
                                    <p className="text-xs text-gray-500">
                                        10 chiffres commençant par 0 (espaces, points, tirets et +33 acceptés)
                                    </p>
                                </div>

                                {/* Statistiques */}
                                <div className="flex justify-around gap-4 pt-4 border-t border-gray-700">
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-yellow-400">{bookings.length}</div>
                                        <div className="text-sm text-gray-400">Réservations</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-yellow-400">{upcomingCount}</div>
                                        <div className="text-sm text-gray-400">À venir</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-yellow-400">#{user.id}</div>
                                        <div className="text-sm text-gray-400">ID Utilisateur</div>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </TabsContent>

                    {/* Réservations Tab */}
                    <TabsContent value="bookings">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white">Mes réservations</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Consultez l&apos;historique de vos sessions de studio
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="rounded-lg border border-gray-700 overflow-hidden">
                                    <Table>
                                        <TableHeader>
                                            <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                                <TableHead className="text-gray-300">Service</TableHead>
                                                <TableHead className="text-gray-300">Date & Heure</TableHead>
                                                <TableHead className="text-gray-300">Durée</TableHead>
                                                <TableHead className="text-gray-300">Statut</TableHead>
                                                <TableHead className="text-gray-300">Réservé le</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {bookingsLoading ? (
                                                <TableRow>
                                                    <TableCell colSpan={5} className="text-center text-gray-400 py-6">
                                                        <Loader2 className="inline mr-2 h-4 w-4 animate-spin"/>
                                                        Chargement de vos réservations…
                                                    </TableCell>
                                                </TableRow>
                                            ) : bookingsError ? (
                                                <TableRow>
                                                    <TableCell colSpan={5} className="text-center text-red-400 py-6">
                                                        {bookingsError}
                                                    </TableCell>
                                                </TableRow>
                                            ) : bookings.length === 0 ? (
                                                <TableRow>
                                                    <TableCell colSpan={5} className="text-center text-gray-400 py-6">
                                                        Aucune réservation pour le moment.
                                                    </TableCell>
                                                </TableRow>
                                            ) : (
                                                bookings.map((booking) => {
                                                    const badge = STATUS_BADGES[booking.status]

                                                    return (
                                                        <TableRow key={booking.id}
                                                                  className="border-gray-700 hover:bg-gray-800/50">
                                                            <TableCell>
                                                                <div className="flex items-center space-x-2 text-yellow-400">
                                                                    {getServiceIcon(booking.service)}
                                                                    <span
                                                                        className="text-white font-medium">{booking.serviceLabel}</span>
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="space-y-1">
                                                                    <div className="flex items-center text-gray-300">
                                                                        <Calendar className="mr-2 h-3 w-3"/>
                                                                        <span className="text-sm capitalize">{dateFormatter.format(booking.startAt)}</span>
                                                                    </div>
                                                                    <div className="flex items-center text-gray-300">
                                                                        <Clock className="mr-2 h-3 w-3"/>
                                                                        <span className="text-sm">
                                                                            {timeFormatter.format(booking.startAt)} – {timeFormatter.format(booking.endAt)}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </TableCell>
                                                            <TableCell
                                                                className="text-gray-300">{booking.duration}</TableCell>
                                                            <TableCell>
                                                                <Badge className={badge.className}>{badge.label}</Badge>
                                                            </TableCell>
                                                            <TableCell
                                                                className="text-gray-300">{shortDateFormatter.format(booking.createdAt)}</TableCell>
                                                        </TableRow>
                                                    )
                                                })
                                            )}
                                        </TableBody>
                                    </Table>
                                </div>

                                <div className="mt-6 text-center">
                                    <Link href="/booking">
                                        <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                                            <Calendar className="mr-2 h-4 w-4"/>
                                            Nouvelle réservation
                                        </Button>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    </TabsContent>
                </Tabs>
            </div>
        </div>
    )
}
