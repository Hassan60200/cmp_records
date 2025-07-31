"use client"

import type React from "react"

import { useState, useEffect } from "react"
import { useAuth } from "@/hooks/useAuth"

// Types
export interface Service {
    id: string
    name: string
    description: string
    icon: string
    duration: string[]
    price: { [key: string]: number }
}

export interface BookingFormData {
    serviceId: string
    startAt: string
    endAt: string
    totalTime: string
    message: string
}

export interface CalendarEvent {
    id: string
    title: string
    start: string
    end: string
    backgroundColor: string
    borderColor: string
    textColor: string
}

export function useBooking() {
    const { user, token } = useAuth()

    // États principaux
    const [services, setServices] = useState<Service[]>([])
    const [selectedServiceId, setSelectedServiceId] = useState<string>("")
    const [selectedService, setSelectedService] = useState<Service | null>(null)
    const [selectedDuration, setSelectedDuration] = useState<string>("")
    const [selectedDate, setSelectedDate] = useState<string>("")
    const [selectedTime, setSelectedTime] = useState<string>("")
    const [message, setMessage] = useState<string>("")
    const [calendarEvents, setCalendarEvents] = useState<CalendarEvent[]>([])

    // États de chargement et erreurs
    const [isLoading, setIsLoading] = useState(false)
    const [isLoadingServices, setIsLoadingServices] = useState(true)
    const [error, setError] = useState<string>("")
    const [success, setSuccess] = useState<string>("")

    // Créneaux horaires disponibles
    const timeSlots = [
        "09:00",
        "10:00",
        "11:00",
        "12:00",
        "13:00",
        "14:00",
        "15:00",
        "16:00",
        "17:00",
        "18:00",
        "19:00",
        "20:00",
        "21:00",
    ]

    // Récupérer les services
    const getServices = async () => {
        try {
            setIsLoadingServices(true)
            const response = await fetch("https://localhost:8000/api/booking/services", {
                method: "GET",
                headers: {
                    "Content-Type": "application/json",
                },
            })

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`)
            }

            const data = await response.json()
            setServices(data)
        } catch (error) {
            console.error("Erreur lors de la récupération des services :", error)
            setError("Impossible de charger les services")
        } finally {
            setIsLoadingServices(false)
        }
    }

    // Récupérer les réservations existantes
    const getBookings = async () => {
        try {
            const response = await fetch("https://localhost:8000/api/bookings", {
                method: "GET",
                headers: {
                    "Content-Type": "application/json",
                    ...(token && { Authorization: `Bearer ${token}` }),
                },
            })

            if (response.ok) {
                const data = await response.json()
                const events =
                    data["hydra:member"]?.map((booking: any) => ({
                        id: booking.id,
                        title: `${booking.service} - ${booking.user?.firstName || "Client"}`,
                        start: booking.startAt,
                        end: booking.endAt,
                        backgroundColor: "#ef4444",
                        borderColor: "#dc2626",
                        textColor: "#ffffff",
                    })) || []

                setCalendarEvents(events)
            }
        } catch (error) {
            console.error("Erreur lors de la récupération des réservations :", error)
        }
    }

    // Gérer le changement de service
    const handleServiceChange = (serviceId: string) => {
        setSelectedServiceId(serviceId)
        const service = services.find((s) => s.id === serviceId)
        setSelectedService(service || null)
        setSelectedDuration("") // Reset duration when service changes
        clearMessages()
    }

    // Gérer la sélection de durée
    const handleDurationChange = (duration: string) => {
        setSelectedDuration(duration)
        clearMessages()
    }

    // Gérer la sélection de date dans le calendrier
    const handleDateSelect = (selectInfo: any) => {
        const selectedDate = selectInfo.startStr.split("T")[0]
        setSelectedDate(selectedDate)
        clearMessages()
    }

    // Gérer la sélection de date manuelle
    const handleDateChange = (date: string) => {
        setSelectedDate(date)
        clearMessages()
    }

    // Gérer la sélection d'heure
    const handleTimeChange = (time: string) => {
        setSelectedTime(time)
        clearMessages()
    }

    // Gérer le changement de message
    const handleMessageChange = (msg: string) => {
        setMessage(msg)
    }

    // Calculer la date de fin basée sur la durée
    const calculateEndTime = (startTime: string, duration: string): string => {
        if (!startTime || !duration) return ""

        const durationHours = Number.parseInt(duration.replace("h", ""))
        const [hours, minutes] = startTime.split(":").map(Number)
        const endHours = hours + durationHours

        return `${endHours.toString().padStart(2, "0")}:${minutes.toString().padStart(2, "0")}`
    }

    // Calculer le prix
    const calculatePrice = (): number => {
        if (!selectedService || !selectedDuration) return 0
        return selectedService.price[selectedDuration] || 0
    }

    // Vérifier si le formulaire est valide
    const isFormValid = (): boolean => {
        return !!(selectedServiceId && selectedDate && selectedTime && selectedDuration && user)
    }

    // Effacer les messages
    const clearMessages = () => {
        setError("")
        setSuccess("")
    }

    // Reset du formulaire
    const resetForm = () => {
        setSelectedServiceId("")
        setSelectedService(null)
        setSelectedDuration("")
        setSelectedDate("")
        setSelectedTime("")
        setMessage("")
        clearMessages()
    }

    // Créer une réservation
    const createBooking = async (e?: React.FormEvent) => {
        if (e) e.preventDefault()

        clearMessages()

        // Validation
        if (!isFormValid()) {
            setError("Veuillez remplir tous les champs obligatoires")
            return false
        }

        setIsLoading(true)

        try {
            const startDateTime = `${selectedDate}T${selectedTime}:00.000Z`
            const endTime = calculateEndTime(selectedTime, selectedDuration)
            const endDateTime = `${selectedDate}T${endTime}:00.000Z`

            const bookingData = {
                startAt: startDateTime,
                endAt: endDateTime,
                totalTime: selectedDuration,
                createdAt: new Date().toISOString().replace("T", " ").substring(0, 19),
                user: `/api/users/${user!.id}`,
                service: selectedServiceId,
                message: message || null,
            }

            const response = await fetch("https://localhost:8000/api/bookings", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Authorization: `Bearer ${token}`,
                },
                body: JSON.stringify(bookingData),
            })

            if (response.ok) {
                const newBooking = await response.json()
                setSuccess("Réservation créée avec succès !")

                // Ajouter la nouvelle réservation au calendrier
                const newEvent: CalendarEvent = {
                    id: newBooking.id,
                    title: `${selectedService?.name} - ${user!.firstName || "Vous"}`,
                    start: startDateTime,
                    end: endDateTime,
                    backgroundColor: "#facc15",
                    borderColor: "#eab308",
                    textColor: "#000000",
                }
                setCalendarEvents([...calendarEvents, newEvent])

                // Reset form après succès
                resetForm()
                return true
            } else {
                const errorData = await response.json()
                setError(errorData.message || "Erreur lors de la création de la réservation")
                return false
            }
        } catch (error) {
            console.error("Erreur lors de la création de la réservation :", error)
            setError("Erreur de connexion au serveur")
            return false
        } finally {
            setIsLoading(false)
        }
    }

    // Initialisation
    useEffect(() => {
        getServices()
        getBookings()
    }, [])

    return {
        // États
        services,
        selectedServiceId,
        selectedService,
        selectedDuration,
        selectedDate,
        selectedTime,
        message,
        calendarEvents,
        isLoading,
        isLoadingServices,
        error,
        success,
        timeSlots,

        // Actions
        handleServiceChange,
        handleDurationChange,
        handleDateSelect,
        handleDateChange,
        handleTimeChange,
        handleMessageChange,
        createBooking,
        resetForm,
        clearMessages,

        // Utilitaires
        calculateEndTime,
        calculatePrice,
        isFormValid,
        getServices,
        getBookings,
    }
}