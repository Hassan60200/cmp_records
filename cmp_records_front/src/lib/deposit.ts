// Acompte en ligne (Stripe Checkout, géré par le back) : estimation avant la réservation et contrôle de l'URL de
// paiement renvoyée par le back. Montants en centimes entiers TTC, comme src/lib/money.ts.
//
// Le pourcentage et le minimum viennent du service choisi (GET /api/booking/services : `depositPercent` =
// BOOKING_DEPOSIT_PERCENT, `minDepositCents` = DepositPolicy::MINIMUM_CENTS) : rien n'est codé en dur ici.

/** Délai d'annulation par le client (Booking::cancelByCustomer), en heures, rappelé dans le récapitulatif. */
export const CUSTOMER_CANCELLATION_NOTICE_HOURS = 48

/** Règles d'acompte d'un service, telles que renvoyées par GET /api/booking/services. */
export interface DepositRules {
    hourlyPriceCents: number | null
    depositPercent: number
    minDepositCents: number
}

const isValidPercent = (percent: unknown): percent is number =>
    typeof percent === "number" && Number.isSafeInteger(percent) && percent >= 1 && percent <= 100

const isValidCents = (value: unknown): value is number =>
    typeof value === "number" && Number.isSafeInteger(value) && value >= 0

/**
 * Acompte d'un prix de séance : prix × % / 100, arrondi au centime demi vers le haut, en entiers.
 * Même règle que DepositPolicy côté back : intdiv(prix × % + 50, 100).
 */
export function depositCentsFor(priceCents: number, percent: number): number {
    if (!isValidCents(priceCents)) throw new RangeError("Prix invalide.")
    if (!isValidPercent(percent)) throw new RangeError("Pourcentage invalide.")
    return Math.floor((priceCents * percent + 50) / 100)
}

export interface DepositEstimate {
    /** Acompte à payer en ligne ; null si aucun acompte n'est dû (montant sous `minDepositCents`). */
    depositCents: number | null
    /** Reste à régler au studio. */
    balanceCents: number
    /** Pourcentage appliqué (celui du back). */
    percent: number
    /** Acompte minimal demandé par le back. */
    minDepositCents: number
}

/**
 * Estimation de l'acompte et du solde pour un prix de séance connu (même règle que DepositPolicy::depositFor :
 * acompte demandé seulement si le service a un tarif et que l'acompte atteint `minDepositCents`).
 * null si le prix est inconnu (service sans tarif) ou si les règles reçues sont invalides.
 */
export function estimateDeposit(rules: DepositRules, priceCents: number | null): DepositEstimate | null {
    if (rules.hourlyPriceCents === null || priceCents === null || !isValidCents(priceCents)) return null
    if (!isValidPercent(rules.depositPercent) || !isValidCents(rules.minDepositCents)) return null
    const deposit = depositCentsFor(priceCents, rules.depositPercent)
    const base = { percent: rules.depositPercent, minDepositCents: rules.minDepositCents }
    if (deposit < rules.minDepositCents) return { ...base, depositCents: null, balanceCents: priceCents }
    return { ...base, depositCents: deposit, balanceCents: priceCents - deposit }
}

/**
 * Avant le choix des heures (prix de la séance inconnu) : un acompte **peut** être demandé pour un service à prix
 * horaire strictement positif. Une fois la durée connue, c'est `estimateDeposit` qui tranche (comme le back).
 */
export const serviceMayRequireDeposit = (hourlyPriceCents: number | null): boolean =>
    hourlyPriceCents !== null && hourlyPriceCents > 0

const STRIPE_CHECKOUT_HOST = "checkout.stripe.com"

/**
 * Défense contre une réponse altérée : seule une page Stripe Checkout en HTTPS est acceptée comme destination de la
 * redirection (aucune clé Stripe n'est nécessaire côté front).
 */
export function isTrustedCheckoutUrl(value: unknown): value is string {
    if (typeof value !== "string" || value === "") return false
    try {
        const url = new URL(value)
        return url.protocol === "https:" && url.hostname === STRIPE_CHECKOUT_HOST && url.username === "" && url.password === ""
    } catch {
        return false
    }
}
