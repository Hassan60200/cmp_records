import { Button } from "@/components/ui/button"
import { Calendar, Loader2 } from "lucide-react"

interface SubmitButtonProps {
  isLoading: boolean
  isFormValid: boolean
}

export function SubmitButton({ isLoading, isFormValid }: SubmitButtonProps) {
  return (
    <Button
      type="submit"
      className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
      disabled={isLoading || !isFormValid}
    >
      {isLoading ? (
        <>
          <Loader2 className="mr-2 h-4 w-4 animate-spin" />
          Réservation en cours...
        </>
      ) : (
        <>
          <Calendar className="mr-2 h-4 w-4" />
          Confirmer la réservation
        </>
      )}
    </Button>
  )
}
