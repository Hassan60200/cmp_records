"use client"

import {Loader2, Music, Mic, Headphones, ChevronDown} from "lucide-react"
import type {Service} from "@/hooks/useBooking"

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
    Mic,
    Headphones,
    Music,
} as const

export function ServiceSelection({
                                     services,
                                     selectedServiceId,
                                     selectedService,
                                     isLoadingServices,
                                     onServiceChange,
                                 }: ServiceSelectionProps) {

    const Icon =
        (selectedService?.icon &&
            iconMap[selectedService.icon as keyof typeof iconMap]) || Music

    return (
        <div className="space-y-4">
            <h3 className="text-lg font-semibold text-white">Service souhaité *</h3>

            {isLoadingServices ? (
                <div className="flex items-center justify-center p-8">
                    <Loader2 className="h-6 w-6 animate-spin text-yellow-400"/>
                    <span className="ml-2 text-gray-400">Chargement des services...</span>
                </div>
            ) : (
                <div className="grid gap-4">
                    <div className="relative">
                        <select
                            value={selectedServiceId}
                            onChange={(e) => onServiceChange(e.target.value)}
                            className="w-full bg-gray-800/50 border border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400 rounded-md py-2 pl-3 pr-10 appearance-none"
                        >
                            <option value="" disabled>
                                Sélectionnez un service
                            </option>
                            {services.map((service) => (
                                <option key={service.id} value={service.id}>
                                    {service.name}
                                </option>
                            ))}
                        </select>
                        <Icon className="absolute right-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-yellow-400"/>
                        <ChevronDown
                            className="absolute right-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400 pointer-events-none"/>
                    </div>
                </div>
            )
            }
        </div>
    )
}

