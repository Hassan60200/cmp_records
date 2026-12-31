import { expect, test } from "@playwright/test"
import { apiToken, createBooking } from "./support/api"
import { ACCOUNTS, PRICED_SERVICE, UNPRICED_SERVICE } from "./support/data"
import { parisDate, wallClock } from "./support/dates"
import { SKIP_STRIPE } from "./support/env"
import { payDepositOnStripe } from "./support/stripe"
import { fillBookingForm, loginViaUi } from "./support/ui"

// Un jour de séance différent par test : deux tests parallèles ne se disputent jamais un créneau.
// Tous à plus de 48 h, pour que l'annulation par le client reste possible.

test.describe("Réservation", () => {
    test("service sans tarif : réservation confirmée directement", async ({ page }) => {
        await loginViaUi(page, ACCOUNTS.freeBooking)

        await fillBookingForm(page, UNPRICED_SERVICE.slug, parisDate(7))
        // Sans tarif : aucun acompte, le bouton confirme directement (pas de passage par Stripe)
        await expect(page.getByRole("button", { name: "Réserver et payer l'acompte" })).toBeHidden()
        await page.getByRole("button", { name: "Confirmer la réservation" }).click()

        const confirmation = page.getByRole("alert").filter({ hasText: /Réservation #\d+ confirmée/ })
        await expect(confirmation).toContainText(`(${UNPRICED_SERVICE.name}). Tarif à définir`)
        const bookingId = (await confirmation.textContent())?.match(/#(\d+)/)?.[1]

        await page.goto("/account/bookings")
        const card = page.getByRole("article", { name: `Réservation #${bookingId}` })
        await expect(card).toContainText("Confirmée")
        await expect(card).toContainText(UNPRICED_SERVICE.name)
    })
})

test.describe("Réservation avec acompte (Stripe en mode test)", () => {
    test.skip(SKIP_STRIPE, "E2E_SKIP_STRIPE=1 : paiement Stripe non testé")

    test("redirection vers Stripe Checkout, paiement par carte, retour confirmé par le webhook", async ({ page }) => {
        const account = ACCOUNTS.paidBooking
        await loginViaUi(page, account)

        await fillBookingForm(page, PRICED_SERVICE.slug, parisDate(9))
        await page.getByLabel(/J'accepte les/).check()
        await page.getByRole("button", { name: "Réserver et payer l'acompte" }).click()

        await payDepositOnStripe(page, account.email, `${account.firstName} ${account.lastName}`)

        // Retour de Stripe, puis confirmation par le webhook relayé par stripe-cli (la page relit le statut)
        await expect(page).toHaveURL(/\/booking\/success\?booking=\d+$/, { timeout: 60_000 })
        await expect(page.getByRole("heading", { name: "Réservation confirmée" })).toBeVisible({ timeout: 60_000 })
        await expect(page.getByText(/Votre acompte de .+ TTC est payé/)).toBeVisible()

        const bookingId = new URL(page.url()).searchParams.get("booking")
        await page.goto("/account/bookings")
        const card = page.getByRole("article", { name: `Réservation #${bookingId}` })
        await expect(card).toContainText("Confirmée")
        await expect(card).toContainText("Acompte payé")
    })

    test("annulation depuis Mon compte à plus de 48 h : acompte remboursé", async ({ page, request }) => {
        const account = ACCOUNTS.cancellation
        // Réservation créée par l'API (en attente d'acompte), acompte payé sur Stripe
        const day = parisDate(11)
        const token = await apiToken(request, account)
        const booking = await createBooking(request, token, {
            service: PRICED_SERVICE.slug,
            startAt: wallClock(day, "10:00"),
            endAt: wallClock(day, "11:00"),
        })
        expect(booking.status).toBe("pending")
        expect(booking.paymentUrl).toMatch(/^https:\/\/checkout\.stripe\.com\//)

        // Connecté avant de payer : /booking/success exige une session
        await loginViaUi(page, account)
        await page.goto(booking.paymentUrl!)
        await payDepositOnStripe(page, account.email, `${account.firstName} ${account.lastName}`)
        await expect(page.getByRole("heading", { name: "Réservation confirmée" })).toBeVisible({ timeout: 60_000 })

        await page.goto("/account/bookings")
        const card = page.getByRole("article", { name: `Réservation #${booking.id}` })
        await expect(card).toContainText("Acompte payé")
        await card.getByRole("button", { name: `Annuler la réservation #${booking.id}` }).click()

        const dialog = page.getByRole("alertdialog", { name: `Annuler la réservation #${booking.id} ?` })
        await dialog.getByRole("button", { name: "Annuler la réservation" }).click()
        await expect(dialog).toBeHidden()

        await expect(page.getByRole("status").filter({ hasText: `Votre réservation #${booking.id} a bien été annulée.` }))
            .toContainText("Votre acompte vous sera intégralement remboursé")
        await expect(card).toContainText("Annulée")
        await expect(card).toContainText("Acompte remboursé")
    })
})
