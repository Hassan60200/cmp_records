"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { parseApiDate } from "@/lib/bookings"
import { getContactSubjectLabel } from "@/lib/contact"

// Réponse brute de GET /admin/messages et PATCH /admin/messages/{id} (AdminContactMessageController)
interface ApiContactMessage {
    id: string // UUID
    name: string
    email: string
    phone: string | null
    subject: string // code du formulaire : "booking", "pricing", ...
    message: string
    read: boolean
    createdAt: string // "YYYY-MM-DD HH:mm:ss"
}

export interface AdminMessage {
    id: string
    name: string
    email: string
    phone: string | null
    subjectLabel: string
    message: string
    read: boolean
    createdAt: Date
}

const toAdminMessage = (raw: ApiContactMessage): AdminMessage => ({
    id: raw.id,
    name: raw.name,
    email: raw.email,
    phone: raw.phone,
    subjectLabel: getContactSubjectLabel(raw.subject),
    message: raw.message,
    read: raw.read,
    createdAt: parseApiDate(raw.createdAt),
})

const authErrorMessage = (status: number): string | null => {
    if (status === 401) return "Votre session a expiré, veuillez vous reconnecter."
    if (status === 403) return "Accès réservé aux administrateurs."
    return null
}

/** Messages du formulaire de contact (admin), les plus récents d'abord (ordre du back). */
export function useAdminMessages() {
    const [messages, setMessages] = useState<AdminMessage[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)
    const [pendingIds, setPendingIds] = useState<ReadonlySet<string>>(new Set())

    const refresh = useCallback(async () => {
        setIsLoading(true)
        setError(null)
        try {
            const res = await apiFetch("/admin/messages")
            if (!res.ok) {
                setError(authErrorMessage(res.status) ?? "Impossible de charger les messages.")
                return
            }
            const data = (await res.json()) as ApiContactMessage[]
            setMessages(data.map(toAdminMessage))
        } catch (err) {
            console.error("Erreur lors du chargement des messages :", err)
            setError("Impossible de charger les messages.")
        } finally {
            setIsLoading(false)
        }
    }, [])

    useEffect(() => {
        void refresh()
    }, [refresh])

    /** Marque un message comme lu ou non lu. */
    const setRead = useCallback(
        async (id: string, read: boolean): Promise<{ ok: true } | { ok: false; message: string }> => {
            setPendingIds((prev) => new Set(prev).add(id))
            try {
                const res = await apiFetch(`/admin/messages/${encodeURIComponent(id)}`, {
                    method: "PATCH",
                    body: JSON.stringify({ read }),
                })
                if (res.status === 404) {
                    setMessages((prev) => prev.filter((m) => m.id !== id))
                    return { ok: false, message: "Ce message n'existe plus." }
                }
                if (!res.ok) {
                    return {
                        ok: false,
                        message:
                            authErrorMessage(res.status) ??
                            (await readApiError(res, "Impossible de mettre à jour le message. Réessayez.")),
                    }
                }
                const updated = toAdminMessage((await res.json()) as ApiContactMessage)
                setMessages((prev) => prev.map((m) => (m.id === id ? updated : m)))
                return { ok: true }
            } catch (err) {
                console.error("Erreur lors de la mise à jour du message :", err)
                return { ok: false, message: "Impossible de mettre à jour le message. Réessayez." }
            } finally {
                setPendingIds((prev) => {
                    const next = new Set(prev)
                    next.delete(id)
                    return next
                })
            }
        },
        [],
    )

    const unreadCount = messages.filter((m) => !m.read).length

    return { messages, unreadCount, isLoading, error, refresh, setRead, pendingIds }
}
