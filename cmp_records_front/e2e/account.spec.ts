import { expect, test } from "@playwright/test"
import { ACCOUNTS } from "./support/data"
import { FRONT_URL } from "./support/env"
import { findLink, waitForEmail } from "./support/mailpit"
import { loginViaUi } from "./support/ui"

test.describe("Comptes", () => {
    test("inscription : compte créé et e-mail de bienvenue reçu", async ({ page, request }) => {
        // Adresse unique : le test reste rejouable sans réinitialiser la base
        const email = `inscription-${Date.now()}@e2e.test`

        await page.goto("/register")
        await page.getByLabel("Prénom").fill("Inès")
        await page.getByLabel("Nom *", { exact: true }).fill("Inscrite")
        await page.getByLabel("Email").fill(email)
        await page.getByLabel("Téléphone").fill("06 12 34 56 78")
        await page.getByLabel(/^Mot de passe/).fill("Inscription-123")
        await page.getByLabel(/^Confirmer le mot de passe/).fill("Inscription-123")
        await page.getByLabel(/J'ai lu la/).check()
        await page.getByRole("button", { name: "Créer mon compte" }).click()

        await expect(page.getByText("Inscription réussie")).toBeVisible()
        // Le formulaire mène ensuite à la page de connexion
        await expect(page).toHaveURL(/\/login$/)

        const welcome = await waitForEmail(request, email, "Bienvenue chez CMP Records")
        expect(welcome.Text).toContain("Inès")

        // Le compte fonctionne : connexion avec le mot de passe choisi
        await loginViaUi(page, { email, firstName: "Inès", lastName: "Inscrite", phone: "0612345678" }, "Inscription-123")
    })

    test("connexion puis déconnexion", async ({ page }) => {
        await loginViaUi(page, ACCOUNTS.login)
        await expect(page.getByRole("button", { name: /Mon compte/ })).toBeVisible()

        await page.getByRole("button", { name: /Mon compte/ }).click()
        await page.getByRole("menuitem", { name: "Se déconnecter" }).click()

        await expect(page.getByRole("link", { name: "Connexion" })).toBeVisible()
        await expect(page.getByRole("button", { name: /Mon compte/ })).toBeHidden()

        // Session réellement terminée : l'espace client renvoie vers la connexion
        await page.goto("/account/bookings")
        await expect(page).toHaveURL(/\/login$/)
    })

    test("mot de passe oublié : lien reçu dans Mailpit, nouveau mot de passe utilisable", async ({ page, request }) => {
        const account = ACCOUNTS.forgotPassword
        const newPassword = `Nouveau-${Date.now()}`

        await page.goto("/forgot-password")
        await page.getByLabel("Adresse email").fill(account.email)
        await page.getByRole("button", { name: "Envoyer le lien" }).click()
        await expect(page.getByRole("heading", { name: "Email envoyé !" })).toBeVisible()

        const email = await waitForEmail(request, account.email, "Réinitialisation de votre mot de passe")
        const link = findLink(email, `${FRONT_URL}/reset-password?token=`)

        await page.goto(link)
        await page.getByLabel("Nouveau mot de passe").fill(newPassword)
        await page.getByLabel("Confirmer le mot de passe").fill(newPassword)
        await page.getByRole("button", { name: "Modifier le mot de passe" }).click()
        await expect(page.getByText("Votre mot de passe a été modifié avec succès !")).toBeVisible()

        await loginViaUi(page, account, newPassword)
    })
})
