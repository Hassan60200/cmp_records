"use client"

import { AlertCircle, ChevronDown, Clock, Euro, Loader2 } from "lucide-react"
import { Button } from "@/components/ui/button"
import { formatHourlyPrice } from "@/lib/money"
import { ServiceIcon } from "@/components/services/service-icon"
import { formatMinutes } from "@/lib/services"
import type { BookableService } from "@/lib/services"

interface ServiceSelectionProps {
    services: BookableService[]
    selectedServiceId: string
    selectedService: BookableService | null
    isLoadingServices: boolean
    servicesError: string
    onServiceChange: (serviceId: string) => void
    onRetry: () => void
}

/** Choix du service (catalogue de l'API) avec son prix horaire et sa durée minimale. */
export function ServiceSelection({
    services,
    selectedServiceId,
    selectedService,
    isLoadingServices,
    servicesError,
    onServiceChange,
    onRetry,
}: ServiceSelectionProps) {
    return (
        <div className="space-y-4">
            <label htmlFor="booking-service" className="block text-lg font-semibold text-white">
                Service souhaité *
            </label>

            {isLoadingServices ? (
                <div role="status" className="flex items-center justify-center p-8">
                    <Loader2 className="h-6 w-6 animate-spin text-yellow-400" aria-hidden="true" />
                    <span className="ml-2 text-gray-400">Chargement des services...</span>
                </div>
            ) : servicesError ? (
                <div role="alert" className="flex flex-wrap items-center gap-3 rounded-md border border-red-700 bg-red-900/50 p-4 text-sm text-red-200">
                    <AlertCircle className="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span className="flex-1">{servicesError}</span>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={onRetry}
                        className="border-red-600 bg-transparent text-red-200 hover:bg-red-900"
                    >
                        Réessayer
                    </Button>
                </div>
            ) : services.length === 0 ? (
                <p role="status" className="text-sm text-gray-400">
                    Aucun service n&apos;est proposé à la réservation pour le moment.
                </p>
            ) : (
                <div className="grid gap-4">
                    <div className="relative">
                        <select
                            id="booking-service"
                            value={selectedServiceId}
                            onChange={(e) => onServiceChange(e.target.value)}
                            aria-describedby={selectedService ? "booking-service-details" : undefined}
                            required
                            className="w-full appearance-none rounded-md border border-gray-600 bg-gray-800/50 py-2 pl-3 pr-16 text-white focus:border-yellow-400 focus:ring-yellow-400"
                        >
                            <option value="" disabled>
                                Sélectionnez un service
                            </option>
                            {services.map((service) => (
                                <option key={service.id} value={service.id}>
                                    {service.name} — {formatHourlyPrice(service.hourlyPriceCents)}
                                </option>
                            ))}
                        </select>
                        <ServiceIcon
                            slug={selectedService?.slug ?? ""}
                            className="pointer-events-none absolute right-9 top-1/2 h-5 w-5 -translate-y-1/2 text-yellow-400"
                        />
                        <ChevronDown
                            className="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400"
                            aria-hidden="true"
                        />
                    </div>

                    {selectedService && (
                        <div
                            id="booking-service-details"
                            className="space-y-2 rounded-md border border-gray-700 bg-gray-800/30 p-4 text-sm"
                        >
                            {selectedService.description && <p className="text-gray-300">{selectedService.description}</p>}
                            <p className="flex flex-wrap gap-x-6 gap-y-1 text-gray-200">
                                <span className="flex items-center">
                                    <Euro className="mr-1.5 h-4 w-4 text-yellow-400" aria-hidden="true" />
                                    {formatHourlyPrice(selectedService.hourlyPriceCents)}
                                    {selectedService.hourlyPriceCents !== null && selectedService.hourlyPriceCents > 0 && " TTC"}
                                </span>
                                <span className="flex items-center">
                                    <Clock className="mr-1.5 h-4 w-4 text-yellow-400" aria-hidden="true" />
                                    Durée minimale : {formatMinutes(selectedService.minDurationMinutes)}
                                </span>
                            </p>
                        </div>
                    )}
                </div>
            )}
        </div>
    )
}
