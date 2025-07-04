"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Search, Calendar, Clock, User, Edit, CheckCircle, XCircle } from "lucide-react"

// Données simulées
const bookings = [
    {
        id: 1,
        clientName: "John Doe",
        email: "john.doe@email.com",
        service: "Enregistrement",
        date: "2024-01-25",
        time: "14:00 - 18:00",
        duration: "4h",
        status: "Confirmé",
        price: "200€",
        createdAt: "2024-01-20",
    },
    {
        id: 2,
        clientName: "Jane Smith",
        email: "jane.smith@email.com",
        service: "Mixage & Mastering",
        date: "2024-01-26",
        time: "10:00 - 14:00",
        duration: "4h",
        status: "En attente",
        price: "150€",
        createdAt: "2024-01-19",
    },
    {
        id: 3,
        clientName: "Mike Johnson",
        email: "mike.johnson@email.com",
        service: "Production",
        date: "2024-01-24",
        time: "16:00 - 20:00",
        duration: "4h",
        status: "Terminé",
        price: "300€",
        createdAt: "2024-01-15",
    },
]

export default function BookingsPage() {
    const [searchTerm, setSearchTerm] = useState("")

    const filteredBookings = bookings.filter(
        (booking) =>
            booking.clientName.toLowerCase().includes(searchTerm.toLowerCase()) ||
            booking.email.toLowerCase().includes(searchTerm.toLowerCase()) ||
            booking.service.toLowerCase().includes(searchTerm.toLowerCase()),
    )

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des réservations</h1>
                    <p className="text-gray-400 mt-2">Planifiez et gérez toutes les sessions de studio</p>
                </div>
                <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                    <Calendar className="mr-2 h-4 w-4" />
                    Nouvelle réservation
                </Button>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Total réservations</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">45</div>
                        <p className="text-xs text-green-400">+8 cette semaine</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Confirmées</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-green-400">32</div>
                        <p className="text-xs text-green-400">71% du total</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">En attente</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-yellow-400">8</div>
                        <p className="text-xs text-yellow-400">À confirmer</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Revenus ce mois</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">8,450€</div>
                        <p className="text-xs text-green-400">+12% vs mois dernier</p>
                    </CardContent>
                </Card>
            </div>

            {/* Bookings List */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Réservations</CardTitle>
                    <CardDescription className="text-gray-400">Gérez toutes les réservations de studio</CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                            <Input
                                placeholder="Rechercher par client, email ou service..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Bookings Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Client</TableHead>
                                    <TableHead className="text-gray-300">Service</TableHead>
                                    <TableHead className="text-gray-300">Date & Heure</TableHead>
                                    <TableHead className="text-gray-300">Durée</TableHead>
                                    <TableHead className="text-gray-300">Prix</TableHead>
                                    <TableHead className="text-gray-300">Statut</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredBookings.map((booking) => (
                                    <TableRow key={booking.id} className="border-gray-700 hover:bg-gray-800/50">
                                        <TableCell>
                                            <div>
                                                <div className="font-medium text-white flex items-center">
                                                    <User className="mr-2 h-4 w-4" />
                                                    {booking.clientName}
                                                </div>
                                                <div className="text-sm text-gray-400">{booking.email}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <Badge className="bg-blue-900/50 text-blue-300 border-blue-700">{booking.service}</Badge>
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
                                            <Badge
                                                className={
                                                    booking.status === "Confirmé"
                                                        ? "bg-green-900/50 text-green-300 border-green-700"
                                                        : booking.status === "En attente"
                                                            ? "bg-yellow-900/50 text-yellow-300 border-yellow-700"
                                                            : booking.status === "Terminé"
                                                                ? "bg-blue-900/50 text-blue-300 border-blue-700"
                                                                : "bg-red-900/50 text-red-300 border-red-700"
                                                }
                                            >
                                                {booking.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center space-x-2">
                                                {booking.status === "En attente" && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="border-green-600 text-green-400 hover:bg-green-900/50 hover:text-green-300 bg-transparent"
                                                    >
                                                        <CheckCircle className="h-3 w-3" />
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                >
                                                    <Edit className="h-3 w-3" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                >
                                                    <XCircle className="h-3 w-3" />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
