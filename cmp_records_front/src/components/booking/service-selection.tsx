"use client"

import { Label } from "@/components/ui/label"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Loader2, Music, Mic, Headphones } from "lucide-react"
import type { Service } from "@/hooks/useBooking"

interface ServiceSelectionProps {
  services: Service[]
  selectedServiceId: string
  selectedService: Service | null
  selectedDuration: string
  isLoadingServices: boolean
  onServiceChange: (serviceId: string) => void
  onDurationChange: (duration: string) => void
  calculatePrice: () => number
}

const iconMap = {
  Mic: Mic,
  Headphones: Headphones,
  Music: Music,
}

export function ServiceSelection({
  services,
  selectedServiceId,
  selectedService,
  selectedDuration,
  isLoadingServices,
  onServiceChange,
  onDurationChange,
  calculatePrice,
}: ServiceSelectionProps) {
  return (
    <div className="space-y-4">
      <h3 className="text-lg font-semibold text-white">Service souhaité *</h3>

      {isLoadingServices ? (
        <div className="flex items-center justify-center p-8">
          <Loader2 className="h-6 w-6 animate-spin text-yellow-400" />
          <span className="ml-2 text-gray-400">Chargement des services...</span>
        </div>
      ) : (
        <div className="grid gap-4">
          {services.map((service) => {
            const IconComponent = iconMap[service.icon as keyof typeof iconMap] || Music
            return (
              <div
                key={service.id}
                className={`p-4 rounded-lg border cursor-pointer transition-all ${
                  selectedServiceId === service.id
                    ? "border-yellow-400 bg-yellow-400/10"
                    : "border-gray-700 hover:border-gray-600"
                }`}
                onClick={() => onServiceChange(service.id)}
              >
                <div className="flex items-start space-x-3">
                  <IconComponent className="h-6 w-6 text-yellow-400 mt-1" />
                  <div className="flex-1">
                    <h4 className="font-semibold text-white">{service.name}</h4>
                    <p className="text-gray-400 text-sm">{service.description}</p>
                  </div>
                </div>
              </div>
            )
          })}
        </div>
      )}

      {selectedService && (
        <div className="space-y-4">
          <div className="space-y-2">
            <Label className="text-gray-300">Durée *</Label>
            <Select value={selectedDuration} onValueChange={onDurationChange}>
              <SelectTrigger className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400">
                <SelectValue placeholder="Sélectionnez la durée" />
              </SelectTrigger>
              <SelectContent className="bg-gray-800 border-gray-600">
                {selectedService.duration.map((duration) => (
                  <SelectItem key={duration} value={duration} className="text-white hover:bg-gray-700">
                    {duration} - {selectedService.price[duration]}€
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          {selectedDuration && (
            <div className="p-4 bg-yellow-400/10 border border-yellow-400/30 rounded-lg">
              <div className="flex justify-between items-center">
                <span className="text-white font-semibold">Prix total :</span>
                <span className="text-yellow-400 font-bold text-xl">{calculatePrice()}€</span>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  )
}
