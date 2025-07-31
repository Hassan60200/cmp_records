import { Badge } from "@/components/ui/badge"

export function BookingHeader() {
  return (
    <div className="text-center mb-12">
      <Badge className="mb-6 bg-yellow-400/20 text-yellow-400 border-yellow-400/30">Réservation</Badge>
      <h1 className="text-4xl md:text-6xl font-bold mb-6 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
        Réservez votre session
      </h1>
      <p className="text-xl text-gray-300 max-w-3xl mx-auto">
        Choisissez votre service, sélectionnez un créneau disponible et réservez votre session de studio en quelques
        clics.
      </p>
    </div>
  )
}
