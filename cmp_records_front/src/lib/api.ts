// Client HTTP unique vers l'API Symfony.
// L'URL vient de NEXT_PUBLIC_API_URL (voir .env.example), avec l'URL de dev en repli.

export const API_BASE_URL = (process.env.NEXT_PUBLIC_API_URL ?? "https://localhost:8000").replace(/\/+$/, "")

export const apiUrl = (path: string): string => `${API_BASE_URL}${path.startsWith("/") ? path : `/${path}`}`

const TOKEN_KEY = "jwt"

const getStoredToken = (): string | null =>
    typeof window === "undefined" ? null : window.localStorage.getItem(TOKEN_KEY)

/**
 * fetch vers l'API : ajoute le JWT stocké (header Authorization) et le Content-Type JSON
 * quand il y a un body. Mettre `auth: false` pour ne jamais envoyer le token.
 */
export function apiFetch(path: string, init: RequestInit & { auth?: boolean } = {}): Promise<Response> {
    const { auth = true, headers, ...rest } = init
    const finalHeaders = new Headers(headers)

    if (!finalHeaders.has("Accept")) finalHeaders.set("Accept", "application/json")
    if (rest.body && !finalHeaders.has("Content-Type")) finalHeaders.set("Content-Type", "application/json")

    const token = auth ? getStoredToken() : null
    if (token && !finalHeaders.has("Authorization")) finalHeaders.set("Authorization", `Bearer ${token}`)

    return fetch(apiUrl(path), { ...rest, headers: finalHeaders })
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
