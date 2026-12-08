// Client HTTP unique vers l'API Symfony.
// L'URL vient de NEXT_PUBLIC_API_URL (voir .env.example), avec l'URL de dev en repli.

export const API_BASE_URL = (process.env.NEXT_PUBLIC_API_URL ?? "https://localhost:8000").replace(/\/+$/, "")

export const apiUrl = (path: string): string => `${API_BASE_URL}${path.startsWith("/") ? path : `/${path}`}`

// Appelé quand une route protégée répond 401 (session absente ou expirée). Enregistré par AuthProvider (useAuth).
let unauthorizedHandler: (() => void) | null = null

export function setUnauthorizedHandler(handler: (() => void) | null): void {
    unauthorizedHandler = handler
}

export type ApiFetchInit = RequestInit & {
    /**
     * `false` pour une route publique (login, logout, inscription, créneaux, contact…) ou une simple
     * vérification de session : un 401 y est rendu tel quel à l'appelant, sans déconnexion ni redirection.
     */
    auth?: boolean
}

/**
 * fetch vers l'API. Le JWT est dans le cookie HttpOnly `BEARER` posé par POST /api/login : illisible en
 * JavaScript, il part tout seul grâce à `credentials: "include"` (jamais de token stocké ni d'en-tête
 * Authorization côté front). Protection CSRF : le back vérifie l'en-tête Origin, que le navigateur pose
 * lui-même sur ces requêtes cross-origin ; rien à ajouter ici.
 * Ajoute le Content-Type JSON quand il y a un body. Un 401 sur une route protégée déclenche le
 * gestionnaire de session expirée (voir `auth`).
 */
export async function apiFetch(path: string, init: ApiFetchInit = {}): Promise<Response> {
    const { auth = true, headers, ...rest } = init
    const finalHeaders = new Headers(headers)

    if (!finalHeaders.has("Accept")) finalHeaders.set("Accept", "application/json")
    if (rest.body && !finalHeaders.has("Content-Type")) finalHeaders.set("Content-Type", "application/json")

    const response = await fetch(apiUrl(path), { ...rest, headers: finalHeaders, credentials: "include" })

    if (response.status === 401 && auth) unauthorizedHandler?.()

    return response
}

/**
 * Message d'erreur renvoyé par l'API (`message` ou `error` selon les routes),
 * ou `fallback` si la réponse n'en contient pas (corps vide ou non JSON).
 */
export async function readApiError(response: Response, fallback: string): Promise<string> {
    try {
        const data: unknown = await response.json()
        if (data && typeof data === "object") {
            const { message, error } = data as { message?: unknown; error?: unknown }
            if (typeof message === "string" && message) return message
            if (typeof error === "string" && error) return error
        }
    } catch {
        // Corps vide ou non JSON : on garde le message par défaut
    }
    return fallback
}
