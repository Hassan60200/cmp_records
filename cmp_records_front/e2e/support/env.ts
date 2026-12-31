/** Adresses de la pile E2E (profil Compose "e2e") ; surchargeables pour une autre pile (CI). */
export const FRONT_URL = process.env.E2E_FRONT_URL ?? "http://localhost:3001"
export const API_URL = process.env.E2E_API_URL ?? "http://localhost:8001"
export const MAILPIT_URL = process.env.E2E_MAILPIT_URL ?? "http://localhost:8025"

/** E2E_SKIP_STRIPE=1 : tests de paiement sautés (pas de clé Stripe de test ni de stripe-cli, en CI par exemple). */
export const SKIP_STRIPE = process.env.E2E_SKIP_STRIPE === "1"

/**
 * Commande qui exécute bin/console dans le back E2E. Défaut : le conteneur php-e2e de la pile Docker locale.
 * En CI (back lancé sur le runner) : E2E_CONSOLE="php cmp_records_back/bin/console" par exemple.
 */
export const CONSOLE_COMMAND = process.env.E2E_CONSOLE ?? "docker compose --profile e2e exec -T php-e2e php bin/console"
