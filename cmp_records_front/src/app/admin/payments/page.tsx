"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table.tsx"
import { Search, CreditCard, Download, Eye, RefreshCw } from "lucide-react"

// Données simulées
const payments = [
    {
        id: 1,
        transactionId: "TXN-2024-001",
        clientName: "John Doe",
        email: "john.doe@email.com",
        service: "Enregistrement",
        amount: "200€",
        method: "Carte bancaire",
        status: "Payé",
        date: "2024-01-20 14:30",
        bookingId: "BK-001",
    },
    {
        id: 2,
        transactionId: "TXN-2024-002",
        clientName: "Jane Smith",
        email: "jane.smith@email.com",
        service: "Mixage & Mastering",
        amount: "150€",
        method: "PayPal",
        status: "En attente",
        date: "2024-01-19 10:15",
        bookingId: "BK-002",
    },
    {
        id: 3,
        transactionId: "TXN-2024-003",
        clientName: "Mike Johnson",
        email: "mike.johnson@email.com",
        service: "Production",
        amount: "300€",
        method: "Virement",
        status: "Échoué",
        date: "2024-01-18 16:45",
        bookingId: "BK-003",
    },
]

export default function PaymentsPage() {
    const [searchTerm, setSearchTerm] = useState("")

    const filteredPayments = payments.filter(
        (payment) =>
            payment.clientName.toLowerCase().includes(searchTerm.toLowerCase()) ||
            payment.email.toLowerCase().includes(searchTerm.toLowerCase()) ||
            payment.transactionId.toLowerCase().includes(searchTerm.toLowerCase()),
    )

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des paiements</h1>
                    <p className="text-gray-400 mt-2">Suivez tous les paiements et transactions</p>
                </div>
                <Button className="bg-yellow-400 text-black hover:bg-yellow-500">
                    <Download className="mr-2 h-4 w-4" />
                    Exporter
                </Button>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Revenus totaux</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">12,450€</div>
                        <p className="text-xs text-green-400">+15% ce mois</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Paiements réussis</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-green-400">89</div>
                        <p className="text-xs text-green-400">94% de réussite</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">En attente</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-yellow-400">5</div>
                        <p className="text-xs text-yellow-400">À traiter</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Échecs</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-red-400">3</div>
                        <p className="text-xs text-red-400">À relancer</p>
                    </CardContent>
                </Card>
            </div>

            {/* Payments List */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Historique des paiements</CardTitle>
                    <CardDescription className="text-gray-400">Consultez toutes les transactions et leur statut</CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                            <Input
                                placeholder="Rechercher par client, email ou ID transaction..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Payments Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Transaction</TableHead>
                                    <TableHead className="text-gray-300">Client</TableHead>
                                    <TableHead className="text-gray-300">Service</TableHead>
                                    <TableHead className="text-gray-300">Montant</TableHead>
                                    <TableHead className="text-gray-300">Méthode</TableHead>
                                    <TableHead className="text-gray-300">Statut</TableHead>
                                    <TableHead className="text-gray-300">Date</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredPayments.map((payment) => (
                                    <TableRow key={payment.id} className="border-gray-700 hover:bg-gray-800/50">
                                        <TableCell>
                                            <div>
                                                <div className="font-medium text-white">{payment.transactionId}</div>
                                                <div className="text-sm text-gray-400">Réservation: {payment.bookingId}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div>
                                                <div className="font-medium text-white">{payment.clientName}</div>
                                                <div className="text-sm text-gray-400">{payment.email}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <Badge className="bg-blue-900/50 text-blue-300 border-blue-700">{payment.service}</Badge>
                                        </TableCell>
                                        <TableCell className="text-yellow-400 font-bold">{payment.amount}</TableCell>
                                        <TableCell>
                                            <div className="flex items-center text-gray-300">
                                                <CreditCard className="mr-2 h-4 w-4" />
                                                {payment.method}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                className={
                                                    payment.status === "Payé"
                                                        ? "bg-green-900/50 text-green-300 border-green-700"
                                                        : payment.status === "En attente"
                                                            ? "bg-yellow-900/50 text-yellow-300 border-yellow-700"
                                                            : "bg-red-900/50 text-red-300 border-red-700"
                                                }
                                            >
                                                {payment.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-gray-300">{payment.date}</TableCell>
                                        <TableCell>
                                            <div className="flex items-center space-x-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                >
                                                    <Eye className="h-3 w-3" />
                                                </Button>
                                                {payment.status === "Échoué" && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="border-yellow-600 text-yellow-400 hover:bg-yellow-900/50 hover:text-yellow-300 bg-transparent"
                                                    >
                                                        <RefreshCw className="h-3 w-3" />
                                                    </Button>
                                                )}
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
