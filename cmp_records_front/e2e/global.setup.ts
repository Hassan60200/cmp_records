import { expect, test as setup } from "@playwright/test"
import { runConsole } from "./support/console"
import { seedSpec } from "./support/data"
import { API_URL, FRONT_URL } from "./support/env"

/**
 * Avant la suite : base E2E recréée (migrations), compteurs du rate limiting vidés, données de test créées.
 * Ne touche jamais la base de dev : la base du back E2E doit se terminer par _e2e (ou _test), sinon arrêt.
 */
setup("réinitialise la base E2E et crée les données de test", async ({ request }) => {
    setup.setTimeout(180_000)

    await expect(request.get(`${API_URL}/`), "back E2E injoignable : lancer `make e2e-up`").resolves.toBeTruthy()
    const front = await request.get(`${FRONT_URL}/login`)
    expect(front.ok(), "front E2E injoignable : lancer `make e2e-up`").toBe(true)

    runConsole("doctrine:database:create --if-not-exists --no-interaction")
    const database = runConsole('dbal:run-sql "SELECT DATABASE() AS name"')
    expect(database, "la base du back E2E doit se terminer par _e2e ou _test").toMatch(/\b\w+_(e2e|test)\b/)

    runConsole("doctrine:database:drop --force --if-exists --no-interaction")
    runConsole("doctrine:database:create --no-interaction")
    runConsole("doctrine:migrations:migrate --no-interaction --allow-no-migration")
    // Compteurs de la limitation de débit (connexions, inscription, mot de passe oublié) : chaque suite part de zéro.
    // Ils sont dans le cache du seul back E2E (volume à part) : la limitation reste active, comme en production.
    runConsole("cache:pool:clear cache.rate_limiter --no-interaction")
    runConsole("app:e2e:seed --no-interaction", seedSpec())

    const services = await request.get(`${API_URL}/api/booking/services`)
    // Statut et début du corps dans le message : en env dev, la page d'erreur Symfony donne l'exception exacte
    const detail = services.ok() ? "" : (await services.text()).slice(0, 2000)
    expect(services.ok(), `GET /api/booking/services : HTTP ${services.status()}\n${detail}`).toBe(true)
})
