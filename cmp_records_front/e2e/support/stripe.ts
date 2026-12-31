import { expect, type Page } from "@playwright/test"

/** Carte de test Stripe toujours acceptée, sans 3-D Secure. */
const TEST_CARD = { number: "4242 4242 4242 4242", expiry: "12 / 34", cvc: "123" }

/**
 * Paie l'acompte sur la page Stripe Checkout (mode test) où se trouve `page`.
 *
 * Page tierce : le formulaire est rendu par Stripe dans une iframe (la seule visible de la page), en français
 * (`locale=fr` imposé par le back). Champs repérés par leurs rôles et libellés accessibles français.
 */
export async function payDepositOnStripe(page: Page, email: string, cardholder: string): Promise<void> {
    await expect(page).toHaveURL(/^https:\/\/checkout\.stripe\.com\//)

    const form = page.locator("iframe").filter({ visible: true }).first().contentFrame()
    // Pas de customer_email transmis par le back : l'adresse est demandée par Stripe
    await form.getByRole("textbox", { name: "E-mail" }).fill(email)
    await form.getByRole("textbox", { name: "Numéro de carte" }).fill(TEST_CARD.number)
    await form.getByRole("textbox", { name: /Date d'expiration/ }).fill(TEST_CARD.expiry)
    await form.getByRole("textbox", { name: "Code de sécurité" }).fill(TEST_CARD.cvc)
    await form.getByRole("textbox", { name: "Nom du titulaire de la carte" }).fill(cardholder)
    await form.getByRole("combobox", { name: "Pays" }).selectOption({ label: "France" })

    await form.getByRole("button", { name: "Payer", exact: true }).click()
}
