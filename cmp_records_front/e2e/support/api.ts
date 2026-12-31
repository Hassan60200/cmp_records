import { expect, type APIRequestContext } from "@playwright/test"
import type { Account } from "./data"
import { PASSWORD } from "./data"
import { API_URL } from "./env"

/**
 * Accès direct à l'API du back E2E pour préparer des données. Le JWT est lu dans le cookie BEARER posé par
 * POST /api/login puis envoyé en `Authorization: Bearer` (accepté par le firewall, et sans cookie l'anti-CSRF
 * n'exige pas d'en-tête Origin).
 */
export async function apiToken(request: APIRequestContext, account: Account, password = PASSWORD): Promise<string> {
    const response = await request.post(`${API_URL}/api/login`, { data: { email: account.email, password } })
    expect(response.status(), `connexion API de ${account.email}`).toBe(200)
    const cookie = response
        .headersArray()
        .find((header) => header.name.toLowerCase() === "set-cookie" && header.value.startsWith("BEARER="))
    expect(cookie, "cookie BEARER posé par /api/login").toBeDefined()
    return cookie!.value.slice("BEARER=".length).split(";")[0]
}

export interface CreatedBooking {
    id: number
    status: "pending" | "confirmed"
    paymentUrl: string | null
}

/** POST /api/bookings au nom de `account` (client pris dans le JWT). */
export async function createBooking(
    request: APIRequestContext,
    token: string,
    booking: { service: string; startAt: string; endAt: string },
): Promise<CreatedBooking> {
    const response = await request.post(`${API_URL}/api/bookings`, {
        headers: { Authorization: `Bearer ${token}` },
        data: booking,
    })
    expect(response.status(), `création de la réservation : ${await response.text()}`).toBe(201)
    return (await response.json()) as CreatedBooking
}
