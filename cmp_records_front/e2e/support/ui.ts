import { expect, type Locator, type Page } from "@playwright/test"
import type { Account } from "./data"
import { PASSWORD } from "./data"

/** Connexion par le formulaire ; le front mène ensuite au profil de l'espace client. */
export async function loginViaUi(page: Page, account: Account, password = PASSWORD): Promise<void> {
    await page.goto("/login")
    await page.getByLabel("Email").fill(account.email)
    await page.getByLabel("Mot de passe", { exact: true }).fill(password)
    await page.getByRole("button", { name: "Se connecter" }).click()
    await expect(page).toHaveURL(/\/account\/profile$/)
}

/**
 * Remplit le formulaire de réservation : service, date, puis la première heure de début libre et la première heure
 * de fin proposée (durée minimale du service). Prendre les heures proposées par le formulaire, plutôt que des heures
 * fixes, garde le test rejouable sans réinitialiser la base (mode UI de Playwright).
 */
export async function fillBookingForm(page: Page, serviceSlug: string, date: string): Promise<{ start: string; end: string }> {
    await page.goto("/booking")
    await page.getByLabel("Service souhaité").selectOption(serviceSlug)
    await page.getByLabel(/^Date \*$/).fill(date)

    const startSelect = page.getByLabel("Heure de début")
    await expect(startSelect).toBeEnabled()
    const start = await firstOptionValue(startSelect)
    await startSelect.selectOption(start)

    const endSelect = page.getByLabel("Heure de fin")
    await expect(endSelect).toBeEnabled()
    const end = await firstOptionValue(endSelect)
    await endSelect.selectOption(end)

    return { start, end }
}

async function firstOptionValue(select: Locator): Promise<string> {
    // Première option réelle (la première est le texte d'invite, désactivée)
    const option = select.locator("option:not([disabled])").first()
    await expect(option).toBeAttached()
    return (await option.getAttribute("value")) ?? ""
}
