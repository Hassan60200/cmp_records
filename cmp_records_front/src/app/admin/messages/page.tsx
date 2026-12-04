"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog"
import { Search, Eye, Reply, Clock, AlertCircle, Loader2, Mail, MailOpen } from "lucide-react"
import { useAdminMessages } from "@/hooks/useAdminMessages"
import type { AdminMessage } from "@/hooks/useAdminMessages"
import { cn } from "@/lib/utils"

const dateTimeFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "short", timeStyle: "short" })

const READ_BADGES = {
    unread: { label: "Nouveau", className: "bg-yellow-900/50 text-yellow-300 border-yellow-700" },
    read: { label: "Lu", className: "bg-blue-900/50 text-blue-300 border-blue-700" },
} as const

export default function MessagesPage() {
    const [searchTerm, setSearchTerm] = useState("")
    const { messages, unreadCount, isLoading, error, refresh, setRead, pendingIds } = useAdminMessages()
    const [selected, setSelected] = useState<AdminMessage | null>(null)
    const [actionError, setActionError] = useState<string | null>(null)

    const toggleRead = async (message: AdminMessage) => {
        setActionError(null)
        const result = await setRead(message.id, !message.read)
        if (!result.ok) setActionError(result.message)
    }

    const needle = searchTerm.trim().toLowerCase()
    const filteredMessages = needle
        ? messages.filter((m) =>
              [m.name, m.email, m.subjectLabel].some((value) => value.toLowerCase().includes(needle)),
          )
        : messages

    // Version à jour du message ouvert (après un changement de statut)
    const selectedMessage = selected ? (messages.find((m) => m.id === selected.id) ?? null) : null

    if (error) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center" role="alert">
                        <AlertCircle className="h-12 w-12 text-red-500 mb-4 mx-auto" aria-hidden="true" />
                        <h2 className="text-lg font-semibold">Erreur de chargement</h2>
                        <p className="text-sm text-gray-400 mt-2">{error}</p>
                        <Button
                            variant="outline"
                            className="mt-6 border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                            onClick={refresh}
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
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center" role="status">
                        <div className="animate-spin h-12 w-12 border-4 border-yellow-400 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <h2 className="text-lg font-semibold">Chargement des messages...</h2>
                    </CardContent>
                </Card>
            </div>
        )
    }

    const readCount = messages.length - unreadCount

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des messages</h1>
                    <p className="text-gray-400 mt-2">Consultez et répondez aux messages de contact</p>
                </div>
            </div>

            {actionError && (
                <div
                    role="alert"
                    className="p-4 rounded-lg border flex items-center bg-red-900/50 border-red-700 text-red-200"
                >
                    <AlertCircle className="h-5 w-5 mr-2" aria-hidden="true" />
                    {actionError}
                </div>
            )}

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Total messages</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">{messages.length}</div>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Non lus</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-yellow-400" aria-live="polite">
                            {unreadCount}
                        </div>
                        <p className="text-xs text-yellow-400">À traiter</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Lus</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">{readCount}</div>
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
                            <Search
                                className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4"
                                aria-hidden="true"
                            />
                            <Input
                                placeholder="Rechercher par nom, email ou sujet..."
                                aria-label="Rechercher un message"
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
                                {filteredMessages.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-gray-400 py-6">
                                            {messages.length === 0
                                                ? "Aucun message pour le moment."
                                                : "Aucun message ne correspond à la recherche."}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    filteredMessages.map((message) => {
                                        const badge = message.read ? READ_BADGES.read : READ_BADGES.unread
                                        const isPending = pendingIds.has(message.id)

                                        return (
                                            <TableRow key={message.id} className="border-gray-700 hover:bg-gray-800/50">
                                                <TableCell>
                                                    <div>
                                                        <div className={cn("text-white", !message.read && "font-semibold")}>
                                                            {message.name}
                                                        </div>
                                                        <div className="text-sm text-gray-400">{message.email}</div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-gray-300 font-medium">{message.subjectLabel}</TableCell>
                                                <TableCell>
                                                    <div className="text-gray-300 max-w-xs truncate">{message.message}</div>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={badge.className}>{badge.label}</Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center text-gray-300">
                                                        <Clock className="mr-2 h-3 w-3" aria-hidden="true" />
                                                        <span className="text-sm">{dateTimeFormatter.format(message.createdAt)}</span>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center space-x-2">
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => setSelected(message)}
                                                            aria-label={`Lire le message de ${message.name}`}
                                                            title="Lire le message"
                                                            className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                        >
                                                            <Eye className="h-3 w-3" aria-hidden="true" />
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            disabled={isPending}
                                                            onClick={() => void toggleRead(message)}
                                                            aria-label={
                                                                message.read
                                                                    ? `Marquer le message de ${message.name} comme non lu`
                                                                    : `Marquer le message de ${message.name} comme lu`
                                                            }
                                                            title={message.read ? "Marquer comme non lu" : "Marquer comme lu"}
                                                            className="border-yellow-600 text-yellow-400 hover:bg-yellow-900/50 hover:text-yellow-300 bg-transparent"
                                                        >
                                                            {isPending ? (
                                                                <Loader2 className="h-3 w-3 animate-spin" aria-hidden="true" />
                                                            ) : message.read ? (
                                                                <Mail className="h-3 w-3" aria-hidden="true" />
                                                            ) : (
                                                                <MailOpen className="h-3 w-3" aria-hidden="true" />
                                                            )}
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        )
                                    })
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Lecture d'un message */}
            <Dialog open={selectedMessage !== null} onOpenChange={(open) => !open && setSelected(null)}>
                <DialogContent className="bg-gray-900 border-gray-700 text-white">
                    {selectedMessage && (
                        <>
                            <DialogHeader>
                                <DialogTitle>{selectedMessage.subjectLabel}</DialogTitle>
                                <DialogDescription className="text-gray-400">
                                    De {selectedMessage.name} ({selectedMessage.email}
                                    {selectedMessage.phone ? `, ${selectedMessage.phone}` : ""}), le{" "}
                                    {dateTimeFormatter.format(selectedMessage.createdAt)}
                                </DialogDescription>
                            </DialogHeader>
                            <p className="whitespace-pre-wrap break-words text-gray-200">{selectedMessage.message}</p>
                            <DialogFooter>
                                <Button
                                    variant="outline"
                                    disabled={pendingIds.has(selectedMessage.id)}
                                    onClick={() => void toggleRead(selectedMessage)}
                                    className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                >
                                    {pendingIds.has(selectedMessage.id) && (
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                                    )}
                                    {selectedMessage.read ? "Marquer comme non lu" : "Marquer comme lu"}
                                </Button>
                                <Button asChild className="bg-yellow-400 text-black hover:bg-yellow-500">
                                    <a href={`mailto:${selectedMessage.email}`}>
                                        <Reply className="mr-2 h-4 w-4" aria-hidden="true" />
                                        Répondre par e-mail
                                    </a>
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    )
}
