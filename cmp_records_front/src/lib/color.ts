// Couleurs des services (calendrier de réservation, légende, admin) : "#RRGGBB" comme HexColor côté back.
// Fonctions pures : aucune dépendance au DOM.

/** Format accepté par le back (HexColor) : "#" suivi de 6 chiffres hexadécimaux, casse indifférente. */
const HEX_COLOR_PATTERN = /^#[0-9A-Fa-f]{6}$/

/** Couleur d'un service créé sans couleur : reprise de HexColor::DEFAULT côté back (repli si la valeur reçue est invalide). */
export const DEFAULT_SERVICE_COLOR = "#94A3B8"

export const BLACK = "#000000"
export const WHITE = "#FFFFFF"
export type TextColor = typeof BLACK | typeof WHITE

/** Vrai si la valeur est au format "#RRGGBB" accepté par le back. */
export const isHexColor = (value: string): boolean => HEX_COLOR_PATTERN.test(value)

/** Écriture unique d'une couleur, comme le back : majuscules, espaces retirés ("#fb7185 " → "#FB7185"). */
export const normalizeHexColor = (value: string): string => value.trim().toUpperCase()

/** Couleur valide normalisée, sinon le repli fourni. */
export const safeHexColor = (value: string | null | undefined, fallback: string = DEFAULT_SERVICE_COLOR): string =>
    value && isHexColor(value.trim()) ? normalizeHexColor(value) : fallback

// Composante sRGB (0-255) linéarisée, formule WCAG 2.x
const linearChannel = (channel: number): number => {
    const c = channel / 255
    return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
}

/** Luminance relative WCAG d'une couleur "#RRGGBB" (0 = noir, 1 = blanc). Couleur invalide : erreur. */
export function relativeLuminance(hex: string): number {
    if (!isHexColor(hex)) throw new Error(`Couleur invalide : ${hex}`)
    const r = parseInt(hex.slice(1, 3), 16)
    const g = parseInt(hex.slice(3, 5), 16)
    const b = parseInt(hex.slice(5, 7), 16)
    return 0.2126 * linearChannel(r) + 0.7152 * linearChannel(g) + 0.0722 * linearChannel(b)
}

/** Ratio de contraste WCAG entre deux couleurs, de 1 (identiques) à 21 (noir / blanc). */
export function contrastRatio(a: string, b: string): number {
    const la = relativeLuminance(a)
    const lb = relativeLuminance(b)
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05)
}

/**
 * Texte le plus lisible sur un fond donné : noir ou blanc, celui qui offre le meilleur ratio de contraste WCAG
 * (égalité : noir). L'un des deux atteint toujours au moins 4,58:1, au-dessus du seuil AA de 4,5:1.
 */
export function readableTextColor(background: string): TextColor {
    return contrastRatio(background, BLACK) >= contrastRatio(background, WHITE) ? BLACK : WHITE
}

/** Ratio formaté à la française pour l'affichage : "8,3:1". */
export const formatContrastRatio = (ratio: number): string =>
    `${(Math.floor(ratio * 10) / 10).toLocaleString("fr-FR", { minimumFractionDigits: 1, maximumFractionDigits: 1 })}:1`
