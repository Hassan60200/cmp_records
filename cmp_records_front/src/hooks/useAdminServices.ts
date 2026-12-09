"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { sortServices } from "@/lib/services"

/** Service vu par l'admin (GET/POST/PATCH /admin/services, ServiceJson::admin). */
export interface AdminService {
    id: string // UUID
    slug: string // unique, jamais modifié
    name: string
    description: string
    hourlyPriceCents: number | null // TTC ; null = sans tarif, 0 = gratuit
    currency: "EUR"
    priced: boolean
    minDurationMinutes: number // multiple de 30, de 30 min à 24 h
    active: boolean
    displayOrder: number // 0 à 9999
    color: string // "#RRGGBB" en majuscules (HexColor côté back)
    bookingsCount: number
    createdAt: string // "YYYY-MM-DD HH:mm:ss"
    updatedAt: string | null
}

/** Corps de POST /admin/services (slug et ordre facultatifs : déduit du nom / placé en dernier). */
export interface NewService {
    name: string
    slug?: string
    description: string
    hourlyPriceCents: number | null
    minDurationMinutes: number
    displayOrder?: number
    active: boolean
    color?: string // "#RRGGBB", casse indifférente ; défaut du back : #94A3B8 (400 si format invalide)
}

/** Corps de PATCH /admin/services/{id} : champs modifiés seulement ; `hourlyPriceCents: null` = sans tarif. */
export type ServiceChanges = Partial<Omit<NewService, "slug">>

// Réponse 200 de DELETE /admin/services/{id}
type ApiServiceRemoval =
    | { outcome: "deleted"; message: string }
    | { outcome: "deactivated"; message: string; service: AdminService | null }

export type ServiceActionResult = { ok: true; message?: string } | { ok: false; message: string }

/** Message lisible d'une réponse en erreur : 400 / 409 / 403 (origine) du back tels quels, sinon message générique. */
async function errorMessageFor(res: Response, fallback: string): Promise<string> {
    if (res.status === 401) return "Votre session a expiré, veuillez vous reconnecter."
    if (res.status === 403) return readApiError(res, "Accès réservé aux administrateurs.")
    if (res.status === 404) return "Ce service n'existe plus : rechargez la liste."
    if (res.status === 400 || res.status === 409) return readApiError(res, fallback)
    return fallback
}

/**
 * Services du studio (admin) : GET, POST, PATCH et DELETE /admin/services.
 * Les modifications mettent à jour la liste localement (sans rechargement complet ni écran de chargement).
 */
export function useAdminServices() {
    const [services, setServices] = useState<AdminService[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)

    const refresh = useCallback(async () => {
        setIsLoading(true)
        setError(null)
        try {
            const res = await apiFetch("/admin/services")
            if (!res.ok) {
                setError(await errorMessageFor(res, "Impossible de charger les services."))
                return
            }
            setServices(sortServices((await res.json()) as AdminService[]))
        } catch (err) {
            console.error("Erreur lors du chargement des services :", err)
            setError("Impossible de charger les services.")
        } finally {
            setIsLoading(false)
        }
    }, [])

    useEffect(() => {
        void refresh()
    }, [refresh])

    const upsert = (service: AdminService) =>
        setServices((prev) => sortServices([...prev.filter((s) => s.id !== service.id), service]))

    const createService = useCallback(async (input: NewService): Promise<ServiceActionResult> => {
        try {
            const res = await apiFetch("/admin/services", { method: "POST", body: JSON.stringify(input) })
            if (!res.ok) return { ok: false, message: await errorMessageFor(res, "Impossible de créer le service.") }
            upsert((await res.json()) as AdminService)
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de la création du service :", err)
            return { ok: false, message: "Impossible de créer le service. Réessayez." }
        }
    }, [])

    const updateService = useCallback(async (id: string, changes: ServiceChanges): Promise<ServiceActionResult> => {
        try {
            const res = await apiFetch(`/admin/services/${encodeURIComponent(id)}`, {
                method: "PATCH",
                body: JSON.stringify(changes),
            })
            if (!res.ok) return { ok: false, message: await errorMessageFor(res, "Impossible de modifier le service.") }
            upsert((await res.json()) as AdminService)
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de la modification du service :", err)
            return { ok: false, message: "Impossible de modifier le service. Réessayez." }
        }
    }, [])

    /** Supprime un service jamais réservé ; sinon le back le désactive. Renvoie le message du back. */
    const removeService = useCallback(async (id: string): Promise<ServiceActionResult> => {
        try {
            const res = await apiFetch(`/admin/services/${encodeURIComponent(id)}`, { method: "DELETE" })
            if (!res.ok) return { ok: false, message: await errorMessageFor(res, "Impossible de supprimer le service.") }
            const removal = (await res.json()) as ApiServiceRemoval
            if (removal.outcome === "deleted") setServices((prev) => prev.filter((s) => s.id !== id))
            else if (removal.service) upsert(removal.service)
            else setServices((prev) => prev.map((s) => (s.id === id ? { ...s, active: false } : s)))
            return { ok: true, message: removal.message }
        } catch (err) {
            console.error("Erreur lors de la suppression du service :", err)
            return { ok: false, message: "Impossible de supprimer le service. Réessayez." }
        }
    }, [])

    return { services, isLoading, error, refresh, createService, updateService, removeService }
}
