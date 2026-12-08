// Montants en centimes TTC (entiers), comme le back (Money) : aucun calcul ni affichage ne passe par un nombre
// d'euros à virgule flottante.

/** Prix horaire maximal accepté par le back (Service::MAX_HOURLY_PRICE_CENTS) : 10 000,00 €. */
export const MAX_HOURLY_PRICE_CENTS = 1_000_000

const integerFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 })

/**
 * Prix d'une séance : prix horaire × minutes / 60, arrondi au centime demi vers le haut, en entiers.
 * Même règle que Money::prorate côté back (intdiv(c × m + 30, 60)) : 3333 × 30 min = 1667, 3333 × 90 min = 5000.
 */
export function prorateCents(hourlyPriceCents: number, minutes: number): number {
    if (!Number.isSafeInteger(hourlyPriceCents) || hourlyPriceCents < 0) throw new RangeError("Prix horaire invalide.")
    if (!Number.isSafeInteger(minutes) || minutes < 0) throw new RangeError("Durée invalide.")
    // Opérandes positifs : Math.floor = division entière ; c × m reste très en deçà de 2^53
    return Math.floor((hourlyPriceCents * minutes + 30) / 60)
}

/** 450000 → "4 500,00 €" (séparateurs français, partie entière formatée par Intl, centimes ajoutés à la main). */
export function formatCents(cents: number): string {
    const sign = cents < 0 ? "-" : ""
    const abs = Math.abs(cents)
    const rest = abs % 100
    const euros = (abs - rest) / 100
    return `${sign}${integerFormatter.format(euros)},${String(rest).padStart(2, "0")} €`
}

/** Prix d'une séance ou d'une réservation : null = « Tarif à définir », 0 = « Gratuit ». */
export function formatPrice(cents: number | null): string {
    if (cents === null) return "Tarif à définir"
    if (cents === 0) return "Gratuit"
    return formatCents(cents)
}

/** Prix horaire d'un service : "45,00 € / h", « Tarif à définir » (null) ou « Gratuit » (0). */
export function formatHourlyPrice(cents: number | null): string {
    if (cents === null || cents === 0) return formatPrice(cents)
    return `${formatCents(cents)} / h`
}

export type EuroInputResult = { ok: true; cents: number | null } | { ok: false; message: string }

/**
 * Saisie d'un prix en euros ("45", "45,5", "45.50", "1 234,56 €") → centimes entiers, sans passer par un float :
 * la chaîne est découpée en partie entière et décimales. Vide = sans tarif (null). Refuse les nombres négatifs,
 * plus de 2 décimales et les montants au-delà de 10 000,00 €.
 */
export function parseEurosToCents(input: string): EuroInputResult {
    // Espaces (y compris insécables) et symbole euro ignorés
    const value = input.replace(/[\s  ]/g, "").replace(/€$/, "")
    if (value === "") return { ok: true, cents: null }
    if (value.startsWith("-")) return { ok: false, message: "Le prix ne peut pas être négatif." }

    const match = /^(\d+)(?:[.,](\d+))?$/.exec(value)
    if (!match) return { ok: false, message: "Saisissez un montant en euros, par exemple 45 ou 45,50." }

    const [, integerPart, decimals = ""] = match
    if (decimals.length > 2) return { ok: false, message: "Le prix ne peut pas avoir plus de 2 décimales." }

    const tooHigh = { ok: false as const, message: `Le prix horaire ne peut pas dépasser ${formatCents(MAX_HOURLY_PRICE_CENTS)}.` }
    const digits = integerPart.replace(/^0+(?=\d)/, "")
    if (digits.length > 5) return tooHigh // garde-fou avant conversion (au-delà de 99 999 €)

    const cents = Number(digits) * 100 + Number(decimals.padEnd(2, "0"))
    if (cents > MAX_HOURLY_PRICE_CENTS) return tooHigh
    return { ok: true, cents }
}

/** Valeur initiale du champ de saisie : 4500 → "45,00", null → "". */
export function centsToEuroInput(cents: number | null): string {
    if (cents === null) return ""
    const rest = cents % 100
    return `${(cents - rest) / 100},${String(rest).padStart(2, "0")}`
}
