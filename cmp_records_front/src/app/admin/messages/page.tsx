"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Search, Eye, Trash2, Reply, Clock } from "lucide-react"

// Données simulées
const messages = [
    {
        id: 1,
        name: "John Doe",
        email: "john.doe@email.com",
        subject: "Réservation de studio",
        message: "Bonjour, je souhaiterais réserver une session d'enregistrement pour la semaine prochaine...",
        status: "Nouveau",
        createdAt: "2024-01-20 14:30",
    },
    {
        id: 2,
        name: "Jane Smith",
        email: "jane.smith@email.com",
        subject: "Tarifs et devis",
        message: "Pourriez-vous m'envoyer vos tarifs pour un projet de mixage et mastering ?",
        status: "Lu",
        createdAt: "2024-01-19 10:15",
    },
    {
        id: 3,
        name: "Mike Johnson",
        email: "mike.johnson@email.com",
        subject: "Collaboration artistique",
        message: "Je suis producteur et j'aimerais discuter d'une éventuelle collaboration...",
        status: "Répondu",
        createdAt: "2024-01-18 16:45",
    },
]

export default function MessagesPage() {
    const [searchTerm, setSearchTerm] = useState("")

    const filteredMessages = messages.filter(
        (message) =>
            message.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
            message.email.toLowerCase().includes(searchTerm.toLowerCase()) ||
            message.subject.toLowerCase().includes(searchTerm.toLowerCase()),
    )

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des messages</h1>
                    <p className="text-gray-400 mt-2">Consultez et répondez aux messages de contact</p>
                </div>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Total messages</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">89</div>
                        <p className="text-xs text-green-400">+5 cette semaine</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Nouveaux</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-yellow-400">12</div>
                        <p className="text-xs text-yellow-400">À traiter</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">En attente</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">8</div>
                        <p className="text-xs text-orange-400">Nécessitent une réponse</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Répondus</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">69</div>
                        <p className="text-xs text-green-400">77% du total</p>
                    </CardContent>
                </Card>
            </div>

            {/* Messages List */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Messages de contact</CardTitle>
                    <CardDescription className="text-gray-400">
                        Gérez tous les messages reçus via le formulaire de contact
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                            <Input
                                placeholder="Rechercher par nom, email ou sujet..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Messages Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Expéditeur</TableHead>
                                    <TableHead className="text-gray-300">Sujet</TableHead>
                                    <TableHead className="text-gray-300">Message</TableHead>
                                    <TableHead className="text-gray-300">Statut</TableHead>
                                    <TableHead className="text-gray-300">Date</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredMessages.map((message) => (
                                    <TableRow key={message.id} className="border-gray-700 hover:bg-gray-800/50">
                                        <TableCell>
                                            <div>
                                                <div className="font-medium text-white">{message.name}</div>
                                                <div className="text-sm text-gray-400">{message.email}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-gray-300 font-medium">{message.subject}</TableCell>
                                        <TableCell>
                                            <div className="text-gray-300 max-w-xs truncate">{message.message}</div>
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                className={
                                                    message.status === "Nouveau"
                                                        ? "bg-yellow-900/50 text-yellow-300 border-yellow-700"
                                                        : message.status === "Lu"
                                                            ? "bg-blue-900/50 text-blue-300 border-blue-700"
                                                            : "bg-green-900/50 text-green-300 border-green-700"
                                                }
                                            >
                                                {message.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center text-gray-300">
                                                <Clock className="mr-2 h-3 w-3" />
                                                <span className="text-sm">{message.createdAt}</span>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center space-x-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                >
                                                    <Eye className="h-3 w-3" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-yellow-600 text-yellow-400 hover:bg-yellow-900/50 hover:text-yellow-300 bg-transparent"
                                                >
                                                    <Reply className="h-3 w-3" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                >
                                                    <Trash2 className="h-3 w-3" />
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
