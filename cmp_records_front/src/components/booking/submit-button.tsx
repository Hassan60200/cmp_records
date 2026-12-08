import { Button } from "@/components/ui/button"
import { Calendar, CreditCard, Loader2 } from "lucide-react"

interface SubmitButtonProps {
  isLoading: boolean
  /** Réservation créée, départ vers la page de paiement Stripe en cours. */
  isRedirecting?: boolean
  isFormValid: boolean
  /** Service à prix positif : la réservation se termine par le paiement de l'acompte. */
  requiresDeposit?: boolean
}

export function SubmitButton({ isLoading, isRedirecting = false, isFormValid, requiresDeposit = false }: SubmitButtonProps) {
  const busy = isLoading || isRedirecting
  return (
    <Button
      type="submit"
      className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
      disabled={busy || !isFormValid}
      aria-busy={busy || undefined}
    >
      {busy ? (
        <>
          <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
          {isRedirecting ? "Redirection vers le paiement sécurisé…" : "Réservation en cours..."}
        </>
      ) : requiresDeposit ? (
        <>
          <CreditCard className="mr-2 h-4 w-4" aria-hidden="true" />
          Réserver et payer l&apos;acompte
        </>
      ) : (
        <>
          <Calendar className="mr-2 h-4 w-4" aria-hidden="true" />
          Confirmer la réservation
        </>
      )}
    </Button>
  )
}
