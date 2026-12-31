import { defineConfig, devices } from "@playwright/test"
import { FRONT_URL } from "./e2e/support/env"

/**
 * Tests de bout en bout contre la pile Docker E2E (profil Compose "e2e", voir docker-compose.yml) :
 * front http://localhost:3001 → back http://localhost:8001 (base cmp_records_e2e), Mailpit et Stripe en mode test.
 * Lancer par `make e2e` (démarre la pile, puis cette suite) ; le projet "setup" réinitialise la base avant les tests.
 */
export default defineConfig({
    testDir: "./e2e",
    // Les tests créent leurs propres données (un compte et un jour de séance chacun) : ils peuvent tourner en parallèle
    fullyParallel: true,
    // Serveurs de dev dans Docker : peu de workers pour ne pas les saturer
    workers: process.env.CI ? 2 : 3,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    // Le paiement Stripe (page hébergée + webhook) et la première compilation des pages par next dev prennent du temps
    timeout: 90_000,
    expect: { timeout: 15_000 },
    reporter: process.env.CI ? [["github"], ["html", { open: "never" }]] : [["list"], ["html", { open: "never" }]],
    use: {
        baseURL: FRONT_URL,
        locale: "fr-FR",
        timezoneId: "Europe/Paris",
        trace: "retain-on-failure",
        screenshot: "only-on-failure",
        navigationTimeout: 45_000,
    },
    projects: [
        { name: "setup", testMatch: /global\.setup\.ts/ },
        {
            name: "chromium",
            use: { ...devices["Desktop Chrome"] },
            dependencies: ["setup"],
        },
    ],
})
