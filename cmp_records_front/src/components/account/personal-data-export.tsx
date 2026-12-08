"use client"

import { useState } from "react"
import { AlertCircle, CheckCircle, Download, FileJson, Loader2 } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import type { ExportResult } from "@/hooks/useAccountSecurity"

interface PersonalDataExportProps {
    isExporting: boolean
    onExport: () => Promise<ExportResult>
}

/** Téléchargement des données personnelles (GET /api/me/export, fichier JSON). */
export function PersonalDataExport({ isExporting, onExport }: PersonalDataExportProps) {
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)

    const handleExport = async () => {
        setMessage(null)
        const result = await onExport()
        setMessage(
            result.ok
                ? { type: "success", text: `Téléchargement lancé : ${result.fileName}` }
                : { type: "error", text: result.message },
        )
    }

    return (
        <Card className="border-gray-700 bg-gray-900/50">
            <CardHeader>
                <div className="flex items-center gap-3">
                    <FileJson className="h-5 w-5 text-yellow-400" aria-hidden="true" />
                    <CardTitle className="text-white">Mes données</CardTitle>
                </div>
                <CardDescription className="text-gray-400">
                    Téléchargez une copie de vos données : profil, réservations (y compris annulées) et messages
                    envoyés via le formulaire de contact avec votre adresse e-mail, au format JSON.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                <Button
                    type="button"
                    onClick={() => void handleExport()}
                    disabled={isExporting}
                    className="bg-yellow-400 text-black hover:bg-yellow-500"
                >
                    {isExporting ? (
                        <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                    ) : (
                        <Download className="h-4 w-4" aria-hidden="true" />
                    )}
                    {isExporting ? "Préparation…" : "Télécharger mes données"}
                </Button>
                <div aria-live="polite" aria-atomic="true">
                    {message && (
                        <p
                            className={
                                message.type === "success"
                                    ? "flex items-center text-sm text-green-300"
                                    : "flex items-center text-sm text-red-300"
                            }
                        >
                            {message.type === "success" ? (
                                <CheckCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                            ) : (
                                <AlertCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                            )}
                            {message.text}
                        </p>
                    )}
                </div>
            </CardContent>
        </Card>
    )
}
