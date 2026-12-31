import { expect, test } from "@playwright/test"
import { apiToken, createBooking } from "./support/api"
import { ACCOUNTS, UNPRICED_SERVICE } from "./support/data"
import { parisDate, wallClock } from "./support/dates"
import { API_URL } from "./support/env"
import { loginViaUi } from "./support/ui"

test.describe("Back-office", () => {
    test("accès admin refusé à un client", async ({ page, request }) => {
        const customer = ACCOUNTS.deniedAdmin
        await loginViaUi(page, customer)

        // Front : la garde du back-office renvoie le client à l'accueil, sans rien afficher
        await page.goto("/admin/planning")
        await expect(page).toHaveURL(/\/$/)
        await expect(page.getByRole("heading", { name: "Planning du studio" })).toBeHidden()
        await page.getByRole("button", { name: /Mon compte/ }).click()
        await expect(page.getByRole("menuitem", { name: "Espace admin" })).toBeHidden()

        // API : la vraie protection
        const token = await apiToken(request, customer)
        const planning = await request.get(`${API_URL}/admin/planning`, { headers: { Authorization: `Bearer ${token}` } })
        expect(planning.status()).toBe(403)
    })

    test("un admin voit la séance d'un client dans le planning", async ({ page, request }) => {
        const customer = ACCOUNTS.planning
        // Demain : toujours dans la grille de la vue mois du mois en cours (6 semaines)
        const day = parisDate(1)
        const token = await apiToken(request, customer)
        const booking = await createBooking(request, token, {
            service: UNPRICED_SERVICE.slug,
            startAt: wallClock(day, "10:00"),
            endAt: wallClock(day, "11:00"),
        })
        expect(booking.status).toBe("confirmed")

        await loginViaUi(page, ACCOUNTS.admin)
        await page.goto("/admin/planning")
        await expect(page.getByRole("heading", { name: "Planning du studio" })).toBeVisible()
        await page.getByRole("button", { name: "Mois" }).click()

        const title = `${customer.firstName} ${customer.lastName} · ${UNPRICED_SERVICE.name}`
        const session = page.getByLabel(new RegExp(`^10:00.*${title}`))
        await expect(session).toBeVisible()

        await session.click()
        const sheet = page.getByRole("dialog", { name: title })
        await expect(sheet).toContainText(`Réservation n° ${booking.id}`)
        await expect(sheet).toContainText(customer.email)
    })
})
