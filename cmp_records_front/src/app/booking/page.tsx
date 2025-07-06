"use client"

import type React from "react"

import { useState } from "react"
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
    const [selectedServiceId, setSelectedServiceId] = useState<string>("")
    const [selectedService, setSelectedService] = useState<Service | null>(null)
    const [isLoading, setIsLoading] = useState(false)
    const [error, setError] = useState("")
    const [selectedDate, setSelectedDate] = useState<string>("")

    const handleServiceChange = (serviceId: string) => {
        const service = services.find((s) => s.id === serviceId) || null
        setSelectedServiceId(serviceId)
        setSelectedService(service)
    }

    const handleDateSelect = (selectInfo: DateSelectArg) => {
        const dateStr = selectInfo.startStr.split("T")[0]
        setSelectedDate(dateStr)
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
                                            right: "dayGridMonth,timeGridWeek",
                                        }}
                                        selectable={true}
                                        select={handleDateSelect}
                                        selectMirror={true}
                                        height="auto"
                                        allDaySlot={false}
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

                    <div className="space-y-6">
                        <Card className="bg-gray-900/50 border-gray-700">
                            <CardHeader>
                                <CardTitle className="text-white">Détails de la réservation</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Choisissez votre service et remplissez les informations
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form className="space-y-6">
                                    <div className="space-y-4">
                                        <h3 className="text-lg font-semibold text-white">Service souhaité *</h3>
                                        <div className="grid gap-4">
                                            {services.map((service) => {
                                                const Icon = service.icon
                                                return (
                                                    <div
                                                        key={service.id}
                                                        className={`p-4 rounded-lg border cursor-pointer transition-all ${
                                                            selectedServiceId === service.id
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

                                    {selectedService && (
                                        <div className="space-y-4">
                                            <Label className="text-gray-300">Durée *</Label>
                                            <Select>
                                                <SelectTrigger className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400">
                                                    <SelectValue placeholder="Sélectionnez la durée" />
                                                </SelectTrigger>
                                                <SelectContent className="bg-gray-800 border-gray-600">
                                                    {selectedService.duration.map((duration) => (
                                                        <SelectItem key={duration} value={duration} className="text-white hover:bg-gray-700">
                                                            {duration}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    )}

                                    <div className="space-y-2">
                                        <Label className="text-gray-300">Nom complet *</Label>
                                        <Input placeholder="John Doe" />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-gray-300">Email *</Label>
                                        <Input type="email" placeholder="john@example.com" />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-gray-300">Message (optionnel)</Label>
                                        <Textarea placeholder="Décrivez votre projet..." className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 min-h-[100px]" />
                                    </div>

                                    <Button type="button" className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold">
                                        Confirmer la réservation
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </div>
    )
}
