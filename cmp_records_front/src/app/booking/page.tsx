"use client"

import type React from "react"

import { useState, useEffect } from "react"
import Link from "next/link"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Badge } from "@/components/ui/badge"
import { Separator } from "@/components/ui/separator"
import { Calendar, Clock, User, Music, Mic, Headphones, CheckCircle, Loader2 } from "lucide-react"
import FullCalendar from "@fullcalendar/react"
import dayGridPlugin from "@fullcalendar/daygrid"
import timeGridPlugin from "@fullcalendar/timegrid"
import interactionPlugin from "@fullcalendar/interaction"
import frLocale from "@fullcalendar/core/locales/fr"
import type { DateSelectArg } from "@fullcalendar/core"

// Types
type Service = typeof services[number]

interface BookingFormData {
    name: string
    email: string
    phone: string
    service: string
    date: string
    time: string
    duration: string
    message: string
}

interface CalendarEvent {
    id: string
    title: string
    start: string
    end: string
    backgroundColor: string
    borderColor: string
    textColor: string
}

// Services disponibles
const services = [
    {
        id: "recording",
        name: "Enregistrement",
        icon: Mic,
        description: "Session d'enregistrement en studio professionnel",
        duration: ["2h", "4h", "6h", "8h"],
        price: { "2h": 100, "4h": 180, "6h": 250, "8h": 320 },
    },
    {
        id: "mixing",
        name: "Mixage & Mastering",
        icon: Headphones,
        description: "Mixage et mastering de vos pistes audio",
        duration: ["2h", "4h", "6h"],
        price: { "2h": 80, "4h": 150, "6h": 200 },
    },
    {
        id: "production",
        name: "Production",
        icon: Music,
        description: "Création d'instrumentales et production complète",
        duration: ["4h", "6h", "8h"],
        price: { "4h": 200, "6h": 280, "8h": 350 },
    },
]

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
]

export default function BookingPage() {
    const [formData, setFormData] = useState<BookingFormData>({
        name: "",
        email: "",
        phone: "",
        service: "",
        date: "",
        time: "",
        duration: "",
        message: "",
    })

    const [selectedService, setSelectedService] = useState<Service | null>(null)
    const [isLoading, setIsLoading] = useState(false)
    const [success, setSuccess] = useState(false)
    const [error, setError] = useState("")
    const [calendarEvents, setCalendarEvents] = useState<CalendarEvent[]>([])

    // Événements simulés pour le calendrier
    useEffect(() => {
        const mockEvents: CalendarEvent[] = [
            {
                id: "1",
                title: "Enregistrement - John D.",
                start: "2024-01-25T14:00:00",
                end: "2024-01-25T18:00:00",
                backgroundColor: "#ef4444",
                borderColor: "#dc2626",
                textColor: "#ffffff",
            },
            {
                id: "2",
                title: "Mixage - Jane S.",
                start: "2024-01-26T10:00:00",
                end: "2024-01-26T14:00:00",
                backgroundColor: "#ef4444",
                borderColor: "#dc2626",
                textColor: "#ffffff",
            },
            {
                id: "3",
                title: "Production - Mike J.",
                start: "2024-01-27T16:00:00",
                end: "2024-01-27T20:00:00",
                backgroundColor: "#ef4444",
                borderColor: "#dc2626",
                textColor: "#ffffff",
            },
        ]
        setCalendarEvents(mockEvents)
    }, [])

    const handleServiceChange = (serviceId: string) => {
        const service = services.find((s) => s.id === serviceId) || null
        setSelectedService(service)
        setFormData({ ...formData, service: serviceId, duration: "" })
    }

    const handleDateSelect = (selectInfo: DateSelectArg) => {
        const selectedDate = selectInfo.startStr.split("T")[0]
        setFormData({ ...formData, date: selectedDate })
    }

    const calculatePrice = () => {
        if (!selectedService || !formData.duration) return 0
        const price = selectedService.price[formData.duration as keyof typeof selectedService.price]
        return price ?? 0
    }

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError("")
        setIsLoading(true)

        // Validation
        if (
            !formData.name ||
            !formData.email ||
            !formData.service ||
            !formData.date ||
            !formData.time ||
            !formData.duration
        ) {
            setError("Tous les champs obligatoires doivent être remplis")
            setIsLoading(false)
            return
        }

        try {
            // Simuler un appel API
            await new Promise((resolve) => setTimeout(resolve, 2000))

            // Ajouter l'événement au calendrier
            const newEvent: CalendarEvent = {
                id: Date.now().toString(),
                title: `${selectedService?.name} - ${formData.name}`,
                start: `${formData.date}T${formData.time}:00`,
                end: `${formData.date}T${String(Number.parseInt(formData.time.split(":")[0]) + Number.parseInt(formData.duration.replace("h", ""))).padStart(2, "0")}:00:00`,
                backgroundColor: "#facc15",
                borderColor: "#eab308",
                textColor: "#000000",
            }

            setCalendarEvents([...calendarEvents, newEvent])
            setSuccess(true)

            // Reset form
            setFormData({
                name: "",
                email: "",
                phone: "",
                service: "",
                date: "",
                time: "",
                duration: "",
                message: "",
            })
            setSelectedService(null)
        } catch (err) {
            console.error(err)
            setError("Erreur lors de la réservation. Veuillez réessayer.")
        } finally {
            setIsLoading(false)
        }
    }

    if (success) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm max-w-md w-full text-center">
                    <CardContent className="p-8">
                        <CheckCircle className="h-16 w-16 text-green-400 mx-auto mb-4" />
                        <h2 className="text-2xl font-bold text-white mb-4">Réservation confirmée !</h2>
                        <p className="text-gray-400 mb-6">
                            Votre demande de réservation a été envoyée avec succès. Nous vous contacterons sous peu pour confirmer
                            votre créneau.
                        </p>
                        <div className="space-y-3">
                            <Button onClick={() => setSuccess(false)} className="w-full bg-yellow-400 text-black hover:bg-yellow-500">
                                Nouvelle réservation
                            </Button>
                            <Link href="/">
                                <Button
                                    variant="outline"
                                    className="w-full border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent"
                                >
                                    Retour à l&apos;accueil
                                </Button>
                            </Link>
                        </div>
                    </CardContent>
                </Card>
            </div>
        )
    }

    return (
        <div className="min-h-screen bg-black text-white">

            <div className="container mx-auto px-4 py-8">
                {/* Header */}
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

                <div className="grid lg:grid-cols-2 gap-12">
                    {/* Calendrier */}
                    <div className="space-y-6">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white flex items-center">
                                    <Calendar className="mr-2 h-5 w-5" />
                                    Planning du studio
                                </CardTitle>
                                <CardDescription className="text-gray-400">
                                    Sélectionnez une date disponible pour votre session
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="fullcalendar-container">
                                    <FullCalendar
                                        plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin]}
                                        initialView="timeGridWeek"
                                        locale={frLocale}
                                        headerToolbar={{
                                            left: "prev,next today",
                                            center: "title",
                                            right: "dayGridMonth,timeGridWeek,timeGridDay",
                                        }}
                                        events={calendarEvents}
                                        selectable={true}
                                        selectMirror={true}
                                        select={handleDateSelect}
                                        height="auto"
                                        slotMinTime="09:00:00"
                                        slotMaxTime="22:00:00"
                                        businessHours={{
                                            daysOfWeek: [1, 2, 3, 4, 5, 6, 0],
                                            startTime: "09:00",
                                            endTime: "22:00",
                                        }}
                                        eventDisplay="block"
                                        dayMaxEvents={3}
                                        moreLinkClick="popover"
                                    />
                                </div>
                            </CardContent>
                        </Card>

                        {/* Légende */}
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardContent className="p-4">
                                <div className="flex items-center justify-between text-sm">
                                    <div className="flex items-center space-x-2">
                                        <div className="w-4 h-4 bg-red-500 rounded"></div>
                                        <span className="text-gray-300">Réservé</span>
                                    </div>
                                    <div className="flex items-center space-x-2">
                                        <div className="w-4 h-4 bg-yellow-400 rounded"></div>
                                        <span className="text-gray-300">Votre réservation</span>
                                    </div>
                                    <div className="flex items-center space-x-2">
                                        <div className="w-4 h-4 bg-green-500 rounded"></div>
                                        <span className="text-gray-300">Disponible</span>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Formulaire de réservation */}
                    <div className="space-y-6">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white">Détails de la réservation</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Remplissez le formulaire pour finaliser votre réservation
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {error && (
                                    <div className="bg-red-900/50 border border-red-700 text-red-200 px-4 py-3 rounded-lg mb-6">
                                        {error}
                                    </div>
                                )}

                                <form onSubmit={handleSubmit} className="space-y-6">
                                    {/* Informations personnelles */}
                                    <div className="space-y-4">
                                        <h3 className="text-lg font-semibold text-white flex items-center">
                                            <User className="mr-2 h-5 w-5" />
                                            Informations personnelles
                                        </h3>

                                        <div className="grid md:grid-cols-2 gap-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="name" className="text-gray-300">
                                                    Nom complet *
                                                </Label>
                                                <Input
                                                    id="name"
                                                    type="text"
                                                    placeholder="John Doe"
                                                    value={formData.name}
                                                    onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                                                    className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                                    required
                                                />
                                            </div>

                                            <div className="space-y-2">
                                                <Label htmlFor="email" className="text-gray-300">
                                                    Email *
                                                </Label>
                                                <Input
                                                    id="email"
                                                    type="email"
                                                    placeholder="john@example.com"
                                                    value={formData.email}
                                                    onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                                                    className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                                    required
                                                />
                                            </div>
                                        </div>

                                        <div className="space-y-2">
                                            <Label htmlFor="phone" className="text-gray-300">
                                                Téléphone
                                            </Label>
                                            <Input
                                                id="phone"
                                                type="tel"
                                                placeholder="+33 6 12 34 56 78"
                                                value={formData.phone}
                                                onChange={(e) => setFormData({ ...formData, phone: e.target.value })}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                            />
                                        </div>
                                    </div>

                                    <Separator className="bg-gray-700" />

                                    {/* Service */}
                                    <div className="space-y-4">
                                        <h3 className="text-lg font-semibold text-white">Service souhaité *</h3>
                                        <div className="grid gap-4">
                                            {services.map((service) => {
                                                const Icon = service.icon
                                                return (
                                                    <div
                                                        key={service.id}
                                                        className={`p-4 rounded-lg border cursor-pointer transition-all ${
                                                            formData.service === service.id
                                                                ? "border-yellow-400 bg-yellow-400/10"
                                                                : "border-gray-700 hover:border-gray-600"
                                                        }`}
                                                        onClick={() => handleServiceChange(service.id)}
                                                    >
                                                        <div className="flex items-start space-x-3">
                                                            <Icon className="h-6 w-6 text-yellow-400 mt-1" />
                                                            <div className="flex-1">
                                                                <h4 className="font-semibold text-white">{service.name}</h4>
                                                                <p className="text-gray-400 text-sm">{service.description}</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                )
                                            })}
                                        </div>
                                    </div>

                                    {/* Durée et prix */}
                                    {selectedService && (
                                        <div className="space-y-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="duration" className="text-gray-300">
                                                    Durée *
                                                </Label>
                                                <Select
                                                    value={formData.duration}
                                                    onValueChange={(value) => setFormData({ ...formData, duration: value })}
                                                >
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

                                            {formData.duration && (
                                                <div className="p-4 bg-yellow-400/10 border border-yellow-400/30 rounded-lg">
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-white font-semibold">Prix total :</span>
                                                        <span className="text-yellow-400 font-bold text-xl">{calculatePrice()}€</span>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    )}

                                    <Separator className="bg-gray-700" />

                                    {/* Date et heure */}
                                    <div className="space-y-4">
                                        <h3 className="text-lg font-semibold text-white flex items-center">
                                            <Clock className="mr-2 h-5 w-5" />
                                            Date et heure
                                        </h3>

                                        <div className="grid md:grid-cols-2 gap-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="date" className="text-gray-300">
                                                    Date *
                                                </Label>
                                                <Input
                                                    id="date"
                                                    type="date"
                                                    value={formData.date}
                                                    onChange={(e) => setFormData({ ...formData, date: e.target.value })}
                                                    className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400"
                                                    required
                                                />
                                            </div>

                                            <div className="space-y-2">
                                                <Label htmlFor="time" className="text-gray-300">
                                                    Heure de début *
                                                </Label>
                                                <Select
                                                    value={formData.time}
                                                    onValueChange={(value) => setFormData({ ...formData, time: value })}
                                                >
                                                    <SelectTrigger className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400">
                                                        <SelectValue placeholder="Sélectionnez l'heure" />
                                                    </SelectTrigger>
                                                    <SelectContent className="bg-gray-800 border-gray-600">
                                                        {timeSlots.map((time) => (
                                                            <SelectItem key={time} value={time} className="text-white hover:bg-gray-700">
                                                                {time}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>
                                    </div>

                                    {/* Message */}
                                    <div className="space-y-2">
                                        <Label htmlFor="message" className="text-gray-300">
                                            Message (optionnel)
                                        </Label>
                                        <Textarea
                                            id="message"
                                            placeholder="Décrivez votre projet, vos besoins spécifiques..."
                                            value={formData.message}
                                            onChange={(e) => setFormData({ ...formData, message: e.target.value })}
                                            className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 min-h-[100px]"
                                        />
                                    </div>

                                    {/* Submit */}
                                    <Button
                                        type="submit"
                                        className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                        disabled={isLoading}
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
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>

            {/* Styles pour FullCalendar */}
            <style jsx global>{`
        .fullcalendar-container .fc {
          background: transparent;
          color: white;
        }

        .fullcalendar-container .fc-theme-standard .fc-scrollgrid {
          border-color: #374151;
        }

        .fullcalendar-container .fc-theme-standard td,
        .fullcalendar-container .fc-theme-standard th {
          border-color: #374151;
        }

        .fullcalendar-container .fc-col-header-cell {
          background: #1f2937;
          color: #d1d5db;
        }

        .fullcalendar-container .fc-daygrid-day {
          background: #111827;
        }

        .fullcalendar-container .fc-daygrid-day:hover {
          background: #1f2937;
        }

        .fullcalendar-container .fc-day-today {
          background: #1f2937 !important;
        }

        .fullcalendar-container .fc-button {
          background: #374151;
          border-color: #4b5563;
          color: #d1d5db;
        }

        .fullcalendar-container .fc-button:hover {
          background: #4b5563;
          border-color: #6b7280;
        }

        .fullcalendar-container .fc-button-primary:not(:disabled).fc-button-active {
          background: #facc15;
          border-color: #eab308;
          color: #000;
        }

        .fullcalendar-container .fc-timegrid-slot {
          border-color: #374151;
        }

        .fullcalendar-container .fc-timegrid-axis {
          color: #9ca3af;
        }

        .fullcalendar-container .fc-event {
          border-radius: 4px;
          font-size: 12px;
          font-weight: 500;
        }

        .fullcalendar-container .fc-more-link {
          color: #facc15;
        }

        .fullcalendar-container .fc-popover {
          background: #1f2937;
          border-color: #374151;
          color: white;
        }

        .fullcalendar-container .fc-popover-header {
          background: #374151;
        }
      `}</style>
        </div>
    )
}
