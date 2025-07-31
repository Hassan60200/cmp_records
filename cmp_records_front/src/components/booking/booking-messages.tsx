import { Alert, AlertDescription } from "@/components/ui/alert"
import { AlertCircle, CheckCircle } from "lucide-react"

interface BookingMessagesProps {
  error: string
  success: string
}

export function BookingMessages({ error, success }: BookingMessagesProps) {
  if (!error && !success) return null

  return (
    <div className="mb-6">
      {error && (
        <Alert className="mb-4 border-red-700 bg-red-900/50">
          <AlertCircle className="h-4 w-4 text-red-400" />
          <AlertDescription className="text-red-200">{error}</AlertDescription>
        </Alert>
      )}

      {success && (
        <Alert className="mb-4 border-green-700 bg-green-900/50">
          <CheckCircle className="h-4 w-4 text-green-400" />
          <AlertDescription className="text-green-200">{success}</AlertDescription>
        </Alert>
      )}
    </div>
  )
}
