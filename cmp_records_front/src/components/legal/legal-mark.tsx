import { cn } from "@/lib/utils"

/**
 * Texte juridique ou d'identité encore manquant ou à faire valider. Le texte est écrit en entier dans le code
 * (`text="[À COMPLÉTER : …]"`) pour rester trouvable par `grep -rn "À COMPLÉTER\|À VALIDER" src`, et son format
 * est vérifié par le type.
 */
export type LegalMarkText = `[À COMPLÉTER : ${string}]` | `[À VALIDER : ${string}]`

export function LegalMark({ text }: { text: LegalMarkText }) {
    const toValidate = text.startsWith("[À VALIDER")

    return (
        <mark
            className={cn(
                "rounded px-1 py-0.5 font-medium [box-decoration-break:clone]",
                toValidate ? "bg-orange-300 text-black" : "bg-yellow-300 text-black",
            )}
        >
            {text}
        </mark>
    )
}
