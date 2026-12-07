"use client"

import type React from "react"

import Link from "next/link"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Badge } from "@/components/ui/badge"
import {
    Send,
    Phone,
    Mail,
    MapPin,
    Clock,
    Music,
    Mic,
    Headphones,
    Instagram,
    Youtube,
    Loader2,
    AlertCircle,
    CheckCircle,
} from "lucide-react"
import { useState } from "react"
import { useContactForm } from "@/hooks/useContactForm"
import { CONTACT_SUBJECTS } from "@/lib/contact"
import { PrivacyPolicyLink } from "@/components/legal/privacy-policy-link"

export default function ContactPage() {
    const [name, setName] = useState("")
    const [email, setEmail] = useState("")
    const [phone, setPhone] = useState("")
    const [subject, setSubject] = useState("")
    const [message, setMessage] = useState("")
    const { send, isSending, error, setError, successMessage } = useContactForm()

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()

        // Validation côté client (le back revalide)
        if (!name.trim() || !email.trim() || !subject || !message.trim()) {
            setError("Tous les champs marqués * sont obligatoires.")
            return
        }

        const sent = await send({ name, email, phone, subject, message })
        if (sent) {
            setName("")
            setEmail("")
            setPhone("")
            setSubject("")
            setMessage("")
        }
    }

    return (
        <div className="min-h-screen bg-black text-white">
            <div className="relative">
                <section className="py-20 px-4 text-center">
                    <div className="container mx-auto">
                        <Badge className="mb-6 bg-yellow-400/20 text-yellow-400 border-yellow-400/30">Contact</Badge>
                        <h1 className="text-5xl md:text-6xl font-bold mb-6 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
                            Contactez-nous
                        </h1>
                        <p className="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                            Une question ? Un projet ? Notre équipe est là pour vous accompagner dans votre démarche artistique.
                        </p>
                    </div>
                </section>

                {/* Contact Content */}
                <section className="py-20 px-4">
                    <div className="container mx-auto">
                        <div className="grid lg:grid-cols-2 gap-12">
                            {/* Formulaire de contact */}
                            <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                                <CardHeader>
                                    <CardTitle className="text-2xl font-bold text-white">Envoyez-nous un message</CardTitle>
                                    <CardDescription className="text-gray-400">
                                        Remplissez le formulaire ci-dessous et nous vous répondrons rapidement.
                                    </CardDescription>
                                </CardHeader>

                                <CardContent>
                                    {/* Messages d'erreur et de succès */}
                                    {error && (
                                        <div
                                            role="alert"
                                            className="bg-red-900/50 border border-red-700 text-red-200 px-4 py-3 rounded-lg mb-6 flex items-start"
                                        >
                                            <AlertCircle className="h-5 w-5 mr-2 flex-shrink-0" aria-hidden="true" />
                                            {error}
                                        </div>
                                    )}

                                    {successMessage && (
                                        <div
                                            role="status"
                                            className="bg-green-900/50 border border-green-700 text-green-200 px-4 py-3 rounded-lg mb-6 flex items-start"
                                        >
                                            <CheckCircle className="h-5 w-5 mr-2 flex-shrink-0" aria-hidden="true" />
                                            {successMessage}
                                        </div>
                                    )}

                                    <form onSubmit={handleSubmit} className="space-y-6" aria-busy={isSending}>
                                        <div className="grid md:grid-cols-2 gap-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="name" className="text-gray-300">
                                                    Nom complet *
                                                </Label>
                                                <Input
                                                    id="name"
                                                    type="text"
                                                    placeholder="John Doe"
                                                    value={name}
                                                    onChange={(e) => setName(e.target.value)}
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
                                                    placeholder="votre@email.com"
                                                    value={email}
                                                    onChange={(e) => setEmail(e.target.value)}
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
                                                value={phone}
                                                onChange={(e) => setPhone(e.target.value)}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                            />
                                        </div>

                                        <div className="space-y-2">
                                            <Label htmlFor="subject" className="text-gray-300">
                                                Sujet *
                                            </Label>
                                            <Select value={subject} onValueChange={setSubject}>
                                                <SelectTrigger id="subject" aria-required="true" className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400">
                                                    <SelectValue placeholder="Sélectionnez un sujet" />
                                                </SelectTrigger>
                                                <SelectContent className="bg-gray-800 border-gray-600">
                                                    {CONTACT_SUBJECTS.map(({ value, label }) => (
                                                        <SelectItem key={value} value={value} className="text-white hover:bg-gray-700">
                                                            {label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div className="space-y-2">
                                            <Label htmlFor="message" className="text-gray-300">
                                                Message *
                                            </Label>
                                            <Textarea
                                                id="message"
                                                placeholder="Décrivez votre projet, vos besoins ou posez votre question..."
                                                value={message}
                                                onChange={(e) => setMessage(e.target.value)}
                                                className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 min-h-[120px]"
                                                required
                                            />
                                        </div>

                                        <p className="text-sm text-gray-400">
                                            Vos données sont utilisées uniquement pour répondre à votre message. En savoir
                                            plus : <PrivacyPolicyLink />.
                                        </p>

                                        <Button
                                            type="submit"
                                            className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                            disabled={isSending}
                                        >
                                            {isSending ? (
                                                <>
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                    Envoi en cours...
                                                </>
                                            ) : (
                                                <>
                                                    <Send className="mr-2 h-4 w-4" />
                                                    Envoyer le message
                                                </>
                                            )}
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>

                            {/* Informations de contact */}
                            <div className="space-y-8">
                                {/* Coordonnées */}
                                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                                    <CardHeader>
                                        <CardTitle className="text-xl font-bold text-white">Nos coordonnées</CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-6">
                                        <div className="flex items-start space-x-4">
                                            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <Phone className="h-6 w-6 text-yellow-400" />
                                            </div>
                                            <div>
                                                <h3 className="font-semibold text-white mb-1">Téléphone</h3>
                                                <p className="text-gray-400">+33 1 23 45 67 89</p>
                                                <p className="text-gray-400">+33 6 98 76 54 32</p>
                                            </div>
                                        </div>

                                        <div className="flex items-start space-x-4">
                                            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <Mail className="h-6 w-6 text-yellow-400" />
                                            </div>
                                            <div>
                                                <h3 className="font-semibold text-white mb-1">Email</h3>
                                                <p className="text-gray-400">contact@cmprecords.fr</p>
                                                <p className="text-gray-400">booking@cmprecords.fr</p>
                                            </div>
                                        </div>

                                        <div className="flex items-start space-x-4">
                                            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <MapPin className="h-6 w-6 text-yellow-400" />
                                            </div>
                                            <div>
                                                <h3 className="font-semibold text-white mb-1">Adresse</h3>
                                                <p className="text-gray-400">123 Rue de la Musique</p>
                                                <p className="text-gray-400">75001 Paris, France</p>
                                            </div>
                                        </div>

                                        <div className="flex items-start space-x-4">
                                            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <Clock className="h-6 w-6 text-yellow-400" />
                                            </div>
                                            <div>
                                                <h3 className="font-semibold text-white mb-1">Horaires</h3>
                                                <p className="text-gray-400">Lun - Ven: 9h - 22h</p>
                                                <p className="text-gray-400">Sam - Dim: 10h - 20h</p>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>

                                {/* Services rapides */}
                                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                                    <CardHeader>
                                        <CardTitle className="text-xl font-bold text-white">Nos services</CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <div className="flex items-center space-x-3">
                                            <Mic className="h-5 w-5 text-yellow-400" />
                                            <span className="text-gray-300">Enregistrement professionnel</span>
                                        </div>
                                        <div className="flex items-center space-x-3">
                                            <Headphones className="h-5 w-5 text-yellow-400" />
                                            <span className="text-gray-300">Mixage & Mastering</span>
                                        </div>
                                        <div className="flex items-center space-x-3">
                                            <Music className="h-5 w-5 text-yellow-400" />
                                            <span className="text-gray-300">Production musicale</span>
                                        </div>
                                    </CardContent>
                                </Card>

                                {/* Réseaux sociaux */}
                                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                                    <CardHeader>
                                        <CardTitle className="text-xl font-bold text-white">Suivez-nous</CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <div className="flex space-x-4">
                                            <a
                                                href="https://www.instagram.com/studiocmprecords/"
                                                className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center hover:bg-yellow-400/30 transition-colors"
                                            >
                                                <Instagram className="h-6 w-6 text-yellow-400" />
                                            </a>
                                            <a
                                                href="https://www.youtube.com/@studiocmprecords"
                                                className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center hover:bg-yellow-400/30 transition-colors"
                                            >
                                                <Youtube className="h-6 w-6 text-yellow-400" />
                                            </a>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>
                    </div>
                </section>

                {/* CTA Section */}
                <section className="py-20 px-4 bg-gradient-to-r from-yellow-400/10 to-yellow-600/10">
                    <div className="container mx-auto text-center">
                        <h2 className="text-4xl font-bold mb-6 text-white">Prêt à démarrer votre projet ?</h2>
                        <p className="text-xl text-gray-300 mb-8 max-w-2xl mx-auto">
                            Contactez-nous dès maintenant pour discuter de votre vision artistique
                        </p>
                        <Link href="/booking">
                            <Button size="lg" className="bg-yellow-400 text-black hover:bg-yellow-500 text-lg px-8">
                                Réserver une session
                            </Button>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    )
}
