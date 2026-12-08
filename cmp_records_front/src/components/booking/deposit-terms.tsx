import { ShieldCheck } from "lucide-react"
import { Label } from "@/components/ui/label"
import { CgvLink } from "@/components/legal/cgv-link"
import { CUSTOMER_CANCELLATION_NOTICE_HOURS } from "@/lib/deposit"

interface DepositTermsProps {
    accepted: boolean
    onAcceptedChange: (accepted: boolean) => void
    disabled?: boolean
}

/**
 * Conditions d'une réservation avec acompte : paiement sur Stripe, règle d'annulation (celle du back :
 * DepositRefundPolicy et Booking::cancelByCustomer) et case « J'accepte les CGV » obligatoire.
 * La case n'est pas envoyée au back, qui n'enregistre pas cette acceptation.
 */
export function DepositTerms({ accepted, onAcceptedChange, disabled = false }: DepositTermsProps) {
    return (
        <section aria-labelledby="deposit-terms-title" className="space-y-3 rounded-md border border-gray-700 p-4 text-sm">
            <h3 id="deposit-terms-title" className="flex items-center font-semibold text-white">
                <ShieldCheck className="mr-2 h-4 w-4 text-yellow-400" aria-hidden="true" />
                Acompte et annulation
            </h3>
            <ul className="list-disc space-y-1 pl-5 text-gray-300">
                <li>
                    L&apos;acompte se paie en ligne par carte sur la page sécurisée de notre prestataire Stripe. La réservation
                    est confirmée dès le paiement ; sans paiement dans le délai indiqué, elle est annulée et le créneau libéré.
                </li>
                <li>Le reste du prix de la séance se règle au studio.</li>
                <li>
                    Vous pouvez annuler jusqu&apos;à {CUSTOMER_CANCELLATION_NOTICE_HOURS} h avant le début de la séance depuis
                    votre espace client : l&apos;acompte vous est alors intégralement remboursé. À moins de{" "}
                    {CUSTOMER_CANCELLATION_NOTICE_HOURS} h du début, l&apos;annulation n&apos;est plus possible en ligne :
                    contactez le studio.
                </li>
                <li>Si le studio annule la séance, l&apos;acompte est toujours remboursé.</li>
            </ul>
            <div className="flex items-start gap-3">
                <input
                    id="cgvAccepted"
                    type="checkbox"
                    checked={accepted}
                    disabled={disabled}
                    onChange={(e) => onAcceptedChange(e.target.checked)}
                    aria-required="true"
                    aria-describedby="cgvAccepted-hint"
                    className="mt-1 h-4 w-4 shrink-0 cursor-pointer accent-yellow-400 outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-gray-900"
                />
                <Label htmlFor="cgvAccepted" className="block text-sm leading-relaxed font-normal text-gray-300">
                    J&apos;accepte les <CgvLink /> *
                </Label>
            </div>
            <p id="cgvAccepted-hint" className="text-xs text-gray-400">
                Obligatoire pour réserver et payer l&apos;acompte.
            </p>
        </section>
    )
}
