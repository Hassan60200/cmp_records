"use client"

import type React from "react"

import Image from "next/image"
import Link from "next/link"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Eye, EyeOff, ArrowLeft, User, Loader2} from "lucide-react"
import {useState} from "react"
import {redirect} from "next/navigation";

export default function RegisterPage() {
    const [email, setEmail] = useState("")
    const [firstName, setFirstName] = useState("")
    const [lastName, setLastName] = useState("")
    const [cellPhone, setCellPhone] = useState("")
    const [password, setPassword] = useState("")
    const [confirmPassword, setConfirmPassword] = useState("")
    const [error, setError] = useState("")
    const [message, setMessage] = useState<string | null>(null)
    const [showPassword, setShowPassword] = useState(false)
    const [showConfirmPassword, setShowConfirmPassword] = useState(false)
    const [isLoading, setIsLoading] = useState(false)

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError("")
        setMessage(null)

        // Validation côté client
        if (!email || !firstName || !lastName || !cellPhone || !password) {
            setError("Tous les champs sont obligatoires")
            return
        }

        if (password !== confirmPassword) {
            setError("Les mots de passe ne correspondent pas")
            return
        }

        setIsLoading(true)

        try {
            const response = await fetch("https://localhost:8000/api/registration", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({email, password, firstName, lastName, cellPhone}),
            })

            if (response.status === 200) {
                setMessage("Inscription réussie 🎉")
                setEmail("")
                setPassword("")
                setConfirmPassword("")
                setFirstName("")
                setLastName("")
                setCellPhone("")
                setTimeout(() => {
                    redirect("/login")
                }, 2000)
            } else {
                const data = await response.json()
                setError(`Erreur : ${data.error || "Inscription échouée"}`)
            }
        } catch (err) {
            setError("Erreur de connexion au serveur.")
        } finally {
            setIsLoading(false)
        }
    }

    return (
        <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
            <div className="absolute inset-0 bg-gradient-to-br from-black via-gray-900 to-black opacity-90"></div>

            {/* Retour à l'accueil */}
            <Link
                href="/"
                className="absolute top-6 left-6 flex items-center text-gray-400 hover:text-yellow-400 transition-colors z-10"
            >
                <ArrowLeft className="h-4 w-4 mr-2"/>
                Retour à l'accueil
            </Link>

            <div className="relative w-full max-w-md">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardHeader className="text-center pb-6">
                        <div className="flex justify-center mb-4">
                            <Image src="/cmp_records_logo.jpg" alt="CMP Records" width={120} height={40}
                                   className="h-12 w-auto"/>
                        </div>
                        <CardTitle className="text-2xl font-bold text-white">Créer un compte</CardTitle>
                        <CardDescription className="text-gray-400">Rejoignez la communauté CMP Records</CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        {error && (
                            <div
                                className="bg-red-900/50 border border-red-700 text-red-200 px-4 py-3 rounded-lg">{error}</div>
                        )}

                        {message && (
                            <div
                                className="bg-green-900/50 border border-green-700 text-green-200 px-4 py-3 rounded-lg">
                                {message}
                            </div>
                        )}

                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="grid grid-cols-2 gap-4">
                                <div className="space-y-2">
                                    <Label htmlFor="firstName" className="text-gray-300">
                                        Prénom *
                                    </Label>
                                    <Input
                                        id="firstName"
                                        type="text"
                                        placeholder="John"
                                        value={firstName}
                                        onChange={(e) => setFirstName(e.target.value)}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                        required
                                    />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="lastName" className="text-gray-300">
                                        Nom *
                                    </Label>
                                    <Input
                                        id="lastName"
                                        type="text"
                                        placeholder="Doe"
                                        value={lastName}
                                        onChange={(e) => setLastName(e.target.value)}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                        required
                                    />
                                </div>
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

                            <div className="space-y-2">
                                <Label htmlFor="cellPhone" className="text-gray-300">
                                    Téléphone *
                                </Label>
                                <Input
                                    id="cellPhone"
                                    type="tel"
                                    placeholder="+33 6 12 34 56 78"
                                    value={cellPhone}
                                    onChange={(e) => setCellPhone(e.target.value)}
                                    className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                                    required
                                />
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="password" className="text-gray-300">
                                    Mot de passe *
                                </Label>
                                <div className="relative">
                                    <Input
                                        id="password"
                                        type={showPassword ? "text" : "password"}
                                        placeholder="••••••••"
                                        value={password}
                                        onChange={(e) => setPassword(e.target.value)}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword(!showPassword)}
                                        className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                    >
                                        {showPassword ? <EyeOff className="h-4 w-4"/> : <Eye className="h-4 w-4"/>}
                                    </button>
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="confirmPassword" className="text-gray-300">
                                    Confirmer le mot de passe *
                                </Label>
                                <div className="relative">
                                    <Input
                                        id="confirmPassword"
                                        type={showConfirmPassword ? "text" : "password"}
                                        placeholder="••••••••"
                                        value={confirmPassword}
                                        onChange={(e) => setConfirmPassword(e.target.value)}
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                                        className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                    >
                                        {showConfirmPassword ? <EyeOff className="h-4 w-4"/> :
                                            <Eye className="h-4 w-4"/>}
                                    </button>
                                </div>
                            </div>
                            <Button
                                type="submit"
                                className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                disabled={isLoading}
                            >
                                {isLoading ? (
                                    <>
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin"/>
                                        Création en cours...
                                    </>
                                ) : (
                                    <>
                                        <User className="mr-2 h-4 w-4"/>
                                        Créer mon compte
                                    </>
                                )}
                            </Button>
                        </form>
                        <div className="text-center">
                            <p className="text-gray-400">
                                Déjà un compte ?{" "}
                                <Link href="/login"
                                      className="text-yellow-400 hover:text-yellow-300 transition-colors font-semibold">
                                    Se connecter
                                </Link>
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
