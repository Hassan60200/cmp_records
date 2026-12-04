"use client"

import { useCallback, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"

// Corps attendu par POST /api/contact (ContactController)
export interface ContactPayload {
    name: string
    email: string
    phone: string
    subject: string
    message: string
}

/** Envoi du formulaire de contact (route publique, limitée à 5 envois par heure et par IP). */
export function useContactForm() {
    const [isSending, setIsSending] = useState(false)
    const [error, setError] = useState<string | null>(null)
    const [successMessage, setSuccessMessage] = useState<string | null>(null)

    const send = useCallback(async (payload: ContactPayload): Promise<boolean> => {
        setIsSending(true)
        setError(null)
        setSuccessMessage(null)

        const phone = payload.phone.trim()
        try {
            // Route publique : pas de token (un token expiré ferait répondre 401 même ici)
            const res = await apiFetch("/api/contact", {
                method: "POST",
                auth: false,
                body: JSON.stringify({
                    name: payload.name.trim(),
                    email: payload.email.trim(),
                    ...(phone ? { phone } : {}),
                    subject: payload.subject,
                    message: payload.message.trim(),
                }),
            })

            if (res.ok) {
                setSuccessMessage("Votre message a bien été envoyé. Nous vous répondrons dans les plus brefs délais.")
                return true
            }

            // 400 (champ invalide) et 429 (trop d'envois) : le back renvoie un message en français
            setError(
                await readApiError(
                    res,
                    res.status === 429
                        ? "Trop de tentatives. Veuillez réessayer plus tard."
                        : "L'envoi du message a échoué. Veuillez réessayer.",
                ),
            )
            return false
        } catch (err) {
            console.error("Erreur lors de l'envoi du message :", err)
            setError("Erreur de connexion au serveur. Veuillez réessayer.")
            return false
        } finally {
            setIsSending(false)
        }
    }, [])

    return { send, isSending, error, setError, successMessage }
}
