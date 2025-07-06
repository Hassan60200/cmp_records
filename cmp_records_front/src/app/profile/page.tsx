"use client"

import { useState } from "react"
import Link from "next/link"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Badge } from "@/components/ui/badge"
import { Separator } from "@/components/ui/separator"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Switch } from "@/components/ui/switch"
import {
    User,
    Calendar,
    Settings,
    Shield,
    Edit,
    Save,
    X,
    Eye,
    EyeOff,
    Music,
    Mic,
    Headphones,
    Clock,
    CheckCircle,
    AlertCircle,
    Loader2,
} from "lucide-react"

// Types
interface UserInfo {
    id: string
    firstName: string
    lastName: string
    email: string
    phone: string
    bio: string
    avatar?: string
    createdAt: string
}

interface Booking {
    id: string
    service: string
    date: string
    time: string
    duration: string
    status: "Confirmé" | "En attente" | "Terminé" | "Annulé"
    price: string
    createdAt: string
}

// Données simulées
const mockUser: UserInfo = {
    id: "1",
    firstName: "John",
    lastName: "Doe",
    email: "john.doe@email.com",
    phone: "+33 6 12 34 56 78",
    bio: "Rappeur passionné depuis 10 ans, toujours à la recherche de nouveaux sons et collaborations.",
    createdAt: "2024-01-15",
}

const mockBookings: Booking[] = [
    {
        id: "1",
        service: "Enregistrement",
        date: "2024-01-25",
        time: "14:00 - 18:00",
        duration: "4h",
        status: "Confirmé",
        price: "200€",
        createdAt: "2024-01-20",
    },
    {
        id: "2",
        service: "Mixage & Mastering",
        date: "2024-01-15",
        time: "10:00 - 14:00",
        duration: "4h",
        status: "Terminé",
        price: "150€",
        createdAt: "2024-01-10",
    },
    {
        id: "3",
        service: "Production",
        date: "2024-02-01",
        time: "16:00 - 20:00",
        duration: "4h",
        status: "En attente",
        price: "300€",
        createdAt: "2024-01-22",
    },
]

export default function ProfilePage() {
    const [user, setUser] = useState<UserInfo>(mockUser)
    const [bookings] = useState<Booking[]>(mockBookings)
    const [isEditing, setIsEditing] = useState(false)
    const [isLoading, setIsLoading] = useState(false)
    const [showPassword, setShowPassword] = useState(false)
    const [showNewPassword, setShowNewPassword] = useState(false)
    const [showConfirmPassword, setShowConfirmPassword] = useState(false)
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)

    // États pour les formulaires
    const [editForm, setEditForm] = useState(user)
    const [passwordForm, setPasswordForm] = useState({
        currentPassword: "",
        newPassword: "",
        confirmPassword: "",
    })
    const [preferences, setPreferences] = useState({
        emailNotifications: true,
        smsNotifications: false,
        marketingEmails: true,
        bookingReminders: true,
    })

    const handleSaveProfile = async () => {
        setIsLoading(true)
        setMessage(null)

        try {
            // Simuler un appel API
            await new Promise((resolve) => setTimeout(resolve, 1000))
            setUser(editForm)
            setIsEditing(false)
            setMessage({ type: "success", text: "Profil mis à jour avec succès !" })
        } catch (error) {
            console.error("Erreur lors de la mise à jour du profil:", error)
            setMessage({ type: "error", text: "Erreur lors de la mise à jour du profil." })
        } finally {
            setIsLoading(false)
        }
    }

    const handleChangePassword = async () => {
        if (passwordForm.newPassword !== passwordForm.confirmPassword) {
            setMessage({ type: "error", text: "Les mots de passe ne correspondent pas." })
            return
        }

        setIsLoading(true)
        setMessage(null)

        try {
            // Simuler un appel API
            await new Promise((resolve) => setTimeout(resolve, 1000))
            setPasswordForm({ currentPassword: "", newPassword: "", confirmPassword: "" })
            setMessage({ type: "success", text: "Mot de passe modifié avec succès !" })
        } catch (error) {
            console.error("Erreur lors du changement de mot de passe:", error)
            setMessage({ type: "error", text: "Erreur lors du changement de mot de passe." })
        } finally {
            setIsLoading(false)
        }
    }

    const getServiceIcon = (service: string) => {
        switch (service) {
            case "Enregistrement":
                return <Mic className="h-4 w-4" />
            case "Mixage & Mastering":
                return <Headphones className="h-4 w-4" />
            case "Production":
                return <Music className="h-4 w-4" />
            default:
                return <Music className="h-4 w-4" />
        }
    }

    const getStatusBadge = (status: string) => {
        const variants = {
            Confirmé: "bg-green-900/50 text-green-300 border-green-700",
            "En attente": "bg-yellow-900/50 text-yellow-300 border-yellow-700",
            Terminé: "bg-blue-900/50 text-blue-300 border-blue-700",
            Annulé: "bg-red-900/50 text-red-300 border-red-700",
        }
        return variants[status as keyof typeof variants] || variants.Confirmé
    }

    return (
        <div className="min-h-screen bg-black text-white">
            <div className="container mx-auto px-4 py-8">
                {/* Header */}
                <div className="flex items-center justify-between mb-8">
                    <div className="flex items-center space-x-4">
                        <div className="w-16 h-16 bg-yellow-400/20 rounded-full flex items-center justify-center">
                            <User className="h-8 w-8 text-yellow-400" />
                        </div>
                        <div>
                            <h1 className="text-3xl font-bold text-white">
                                {user.firstName} {user.lastName}
                            </h1>
                            <p className="text-gray-400">Membre depuis {new Date(user.createdAt).toLocaleDateString("fr-FR")}</p>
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
                                <CheckCircle className="h-5 w-5 mr-2" />
                            ) : (
                                <AlertCircle className="h-5 w-5 mr-2" />
                            )}
                            {message.text}
                        </div>
                    </div>
                )}

                {/* Tabs */}
                <Tabs defaultValue="profile" className="space-y-6">
                    <TabsList className="grid w-full grid-cols-4 bg-gray-900/50 border border-gray-700">
                        <TabsTrigger
                            value="profile"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <User className="mr-2 h-4 w-4" />
                            Profil
                        </TabsTrigger>
                        <TabsTrigger
                            value="bookings"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <Calendar className="mr-2 h-4 w-4" />
                            Réservations
                        </TabsTrigger>
                        <TabsTrigger
                            value="security"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <Shield className="mr-2 h-4 w-4" />
                            Sécurité
                        </TabsTrigger>
                        <TabsTrigger
                            value="preferences"
                            className="data-[state=active]:bg-yellow-400 data-[state=active]:text-black text-gray-300"
                        >
                            <Settings className="mr-2 h-4 w-4" />
                            Préférences
                        </TabsTrigger>
                    </TabsList>

                    {/* Profil Tab */}
                    <TabsContent value="profile">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <div className="flex items-center justify-between">
                                    <div>
                                        <CardTitle className="text-white">Informations personnelles</CardTitle>
                                        <CardDescription className="text-gray-400">
                                            Gérez vos informations de profil et vos préférences
                                        </CardDescription>
                                    </div>
                                    {!isEditing ? (
                                        <Button onClick={() => setIsEditing(true)} className="bg-yellow-400 text-black hover:bg-yellow-500">
                                            <Edit className="mr-2 h-4 w-4" />
                                            Modifier
                                        </Button>
                                    ) : (
                                        <div className="flex space-x-2">
                                            <Button
                                                onClick={handleSaveProfile}
                                                disabled={isLoading}
                                                className="bg-green-600 text-white hover:bg-green-700"
                                            >
                                                {isLoading ? (
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                ) : (
                                                    <Save className="mr-2 h-4 w-4" />
                                                )}
                                                Sauvegarder
                                            </Button>
                                            <Button
                                                onClick={() => {
                                                    setIsEditing(false)
                                                    setEditForm(user)
                                                }}
                                                variant="outline"
                                                className="border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent"
                                            >
                                                <X className="mr-2 h-4 w-4" />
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
                                            value={isEditing ? editForm.firstName : user.firstName}
                                            onChange={(e) => setEditForm({ ...editForm, firstName: e.target.value })}
                                            disabled={!isEditing}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="lastName" className="text-gray-300">
                                            Nom
                                        </Label>
                                        <Input
                                            id="lastName"
                                            value={isEditing ? editForm.lastName : user.lastName}
                                            onChange={(e) => setEditForm({ ...editForm, lastName: e.target.value })}
                                            disabled={!isEditing}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                        />
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="email" className="text-gray-300">
                                        Email
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={isEditing ? editForm.email : user.email}
                                        onChange={(e) => setEditForm({ ...editForm, email: e.target.value })}
                                        disabled={!isEditing}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                    />
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="phone" className="text-gray-300">
                                        Téléphone
                                    </Label>
                                    <Input
                                        id="phone"
                                        type="tel"
                                        value={isEditing ? editForm.phone : user.phone}
                                        onChange={(e) => setEditForm({ ...editForm, phone: e.target.value })}
                                        disabled={!isEditing}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50"
                                    />
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="bio" className="text-gray-300">
                                        Bio
                                    </Label>
                                    <Textarea
                                        id="bio"
                                        value={isEditing ? editForm.bio : user.bio}
                                        onChange={(e) => setEditForm({ ...editForm, bio: e.target.value })}
                                        disabled={!isEditing}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50 min-h-[100px]"
                                        placeholder="Parlez-nous de vous, votre style musical, vos projets..."
                                    />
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
                                                <TableHead className="text-gray-300">Prix</TableHead>
                                                <TableHead className="text-gray-300">Statut</TableHead>
                                                <TableHead className="text-gray-300">Réservé le</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {bookings.map((booking) => (
                                                <TableRow key={booking.id} className="border-gray-700 hover:bg-gray-800/50">
                                                    <TableCell>
                                                        <div className="flex items-center space-x-2">
                                                            {getServiceIcon(booking.service)}
                                                            <span className="text-white font-medium">{booking.service}</span>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell>
                                                        <div className="space-y-1">
                                                            <div className="flex items-center text-gray-300">
                                                                <Calendar className="mr-2 h-3 w-3" />
                                                                <span className="text-sm">{booking.date}</span>
                                                            </div>
                                                            <div className="flex items-center text-gray-300">
                                                                <Clock className="mr-2 h-3 w-3" />
                                                                <span className="text-sm">{booking.time}</span>
                                                            </div>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="text-gray-300">{booking.duration}</TableCell>
                                                    <TableCell className="text-yellow-400 font-semibold">{booking.price}</TableCell>
                                                    <TableCell>
                                                        <Badge className={getStatusBadge(booking.status)}>{booking.status}</Badge>
                                                    </TableCell>
                                                    <TableCell className="text-gray-300">{booking.createdAt}</TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>

                                <div className="mt-6 text-center">
                                    <Link href="/booking">
                                        <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                                            <Calendar className="mr-2 h-4 w-4" />
                                            Nouvelle réservation
                                        </Button>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    </TabsContent>

                    {/* Sécurité Tab */}
                    <TabsContent value="security">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white">Sécurité du compte</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Modifiez votre mot de passe et gérez la sécurité de votre compte
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="space-y-4">
                                    <div className="space-y-2">
                                        <Label htmlFor="currentPassword" className="text-gray-300">
                                            Mot de passe actuel
                                        </Label>
                                        <div className="relative">
                                            <Input
                                                id="currentPassword"
                                                type={showPassword ? "text" : "password"}
                                                value={passwordForm.currentPassword}
                                                onChange={(e) => setPasswordForm({ ...passwordForm, currentPassword: e.target.value })}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                                placeholder="Entrez votre mot de passe actuel"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => setShowPassword(!showPassword)}
                                                className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                            >
                                                {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                            </button>
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="newPassword" className="text-gray-300">
                                            Nouveau mot de passe
                                        </Label>
                                        <div className="relative">
                                            <Input
                                                id="newPassword"
                                                type={showNewPassword ? "text" : "password"}
                                                value={passwordForm.newPassword}
                                                onChange={(e) => setPasswordForm({ ...passwordForm, newPassword: e.target.value })}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                                placeholder="Entrez votre nouveau mot de passe"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => setShowNewPassword(!showNewPassword)}
                                                className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                            >
                                                {showNewPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                            </button>
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="confirmPassword" className="text-gray-300">
                                            Confirmer le nouveau mot de passe
                                        </Label>
                                        <div className="relative">
                                            <Input
                                                id="confirmPassword"
                                                type={showConfirmPassword ? "text" : "password"}
                                                value={passwordForm.confirmPassword}
                                                onChange={(e) => setPasswordForm({ ...passwordForm, confirmPassword: e.target.value })}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                                placeholder="Confirmez votre nouveau mot de passe"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                                                className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                            >
                                                {showConfirmPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                            </button>
                                        </div>
                                    </div>

                                    <Button
                                        onClick={handleChangePassword}
                                        disabled={isLoading || !passwordForm.currentPassword || !passwordForm.newPassword}
                                        className="bg-yellow-400 text-black hover:bg-yellow-500"
                                    >
                                        {isLoading ? (
                                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                        ) : (
                                            <Shield className="mr-2 h-4 w-4" />
                                        )}
                                        Changer le mot de passe
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </TabsContent>

                    {/* Préférences Tab */}
                    <TabsContent value="preferences">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white">Préférences</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Gérez vos préférences de notifications et de communication
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div className="space-y-0.5">
                                            <Label className="text-white">Notifications par email</Label>
                                            <p className="text-sm text-gray-400">Recevoir les notifications importantes par email</p>
                                        </div>
                                        <Switch
                                            checked={preferences.emailNotifications}
                                            onCheckedChange={(checked) => setPreferences({ ...preferences, emailNotifications: checked })}
                                            className="data-[state=checked]:bg-yellow-400"
                                        />
                                    </div>

                                    <Separator className="bg-gray-700" />

                                    <div className="flex items-center justify-between">
                                        <div className="space-y-0.5">
                                            <Label className="text-white">Notifications SMS</Label>
                                            <p className="text-sm text-gray-400">Recevoir les rappels de réservation par SMS</p>
                                        </div>
                                        <Switch
                                            checked={preferences.smsNotifications}
                                            onCheckedChange={(checked) => setPreferences({ ...preferences, smsNotifications: checked })}
                                            className="data-[state=checked]:bg-yellow-400"
                                        />
                                    </div>

                                    <Separator className="bg-gray-700" />

                                    <div className="flex items-center justify-between">
                                        <div className="space-y-0.5">
                                            <Label className="text-white">Emails marketing</Label>
                                            <p className="text-sm text-gray-400">Recevoir les offres spéciales et actualités</p>
                                        </div>
                                        <Switch
                                            checked={preferences.marketingEmails}
                                            onCheckedChange={(checked) => setPreferences({ ...preferences, marketingEmails: checked })}
                                            className="data-[state=checked]:bg-yellow-400"
                                        />
                                    </div>

                                    <Separator className="bg-gray-700" />

                                    <div className="flex items-center justify-between">
                                        <div className="space-y-0.5">
                                            <Label className="text-white">Rappels de réservation</Label>
                                            <p className="text-sm text-gray-400">Recevoir des rappels avant vos sessions</p>
                                        </div>
                                        <Switch
                                            checked={preferences.bookingReminders}
                                            onCheckedChange={(checked) => setPreferences({ ...preferences, bookingReminders: checked })}
                                            className="data-[state=checked]:bg-yellow-400"
                                        />
                                    </div>
                                </div>

                                <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                                    <Save className="mr-2 h-4 w-4" />
                                    Sauvegarder les préférences
                                </Button>
                            </CardContent>
                        </Card>
                    </TabsContent>
                </Tabs>
            </div>
        </div>
    )
}
