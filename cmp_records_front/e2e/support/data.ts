/**
 * Données créées avant la suite par `app:e2e:seed` (voir global.setup.ts) dans la base E2E, vidée juste avant.
 * Chaque test a son propre compte : les tests restent indépendants et peuvent tourner en parallèle.
 */
export const PASSWORD = "E2e-Password-123"

export interface Account {
    email: string
    firstName: string
    lastName: string
    phone: string
    admin?: boolean
}

export const ACCOUNTS = {
    admin: { email: "admin@e2e.test", firstName: "Ada", lastName: "Admin", phone: "0600000001", admin: true },
    login: { email: "login@e2e.test", firstName: "Louis", lastName: "Login", phone: "0600000002" },
    freeBooking: { email: "free-booking@e2e.test", firstName: "Fanny", lastName: "Gratuit", phone: "0600000003" },
    paidBooking: { email: "paid-booking@e2e.test", firstName: "Paul", lastName: "Payant", phone: "0600000004" },
    cancellation: { email: "cancellation@e2e.test", firstName: "Camille", lastName: "Annule", phone: "0600000005" },
    forgotPassword: { email: "forgot-password@e2e.test", firstName: "Oscar", lastName: "Oubli", phone: "0600000006" },
    deniedAdmin: { email: "denied-admin@e2e.test", firstName: "Denis", lastName: "Refus", phone: "0600000007" },
    planning: { email: "planning@e2e.test", firstName: "Pauline", lastName: "Planning", phone: "0600000008" },
} satisfies Record<string, Account>

/** Service historique sans tarif (créé par les migrations) : réservation confirmée d'emblée. */
export const UNPRICED_SERVICE = { slug: "recording", name: "Enregistrement" }

/** Service avec tarif (créé par le seed) : acompte de 30 % payé sur Stripe Checkout. */
export const PRICED_SERVICE = {
    slug: "e2e-studio",
    name: "Studio E2E",
    description: "Service avec tarif des tests de bout en bout",
    hourlyPriceCents: 4000,
    minDurationMinutes: 60,
    color: "#A78BFA",
}

export function seedSpec(): string {
    return JSON.stringify({
        password: PASSWORD,
        users: Object.values(ACCOUNTS),
        services: [PRICED_SERVICE],
    })
}
