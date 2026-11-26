"use client"

import { apiUrl, readApiError } from "@/lib/api"
import type React from "react"

import {useState} from "react"
import Image from "next/image"
import Link from "next/link"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Mail, Loader2, CheckCircle, AlertCircle} from "lucide-react"

export default function ForgotPasswordPage() {
    const [email, setEmail] = useState("")
    const [isLoading, setIsLoading] = useState(false)
    const [isSuccess, setIsSuccess] = useState(false)
    const [error, setError] = useState("")

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError("")
        setIsLoading(true)

        if (!email) {
            setError("L'adresse email est obligatoire")
            setIsLoading(false)
            return
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
        if (!emailRegex.test(email)) {
            setError("Veuillez entrer une adresse email valide")
            setIsLoading(false)
            return
        }

        try {
            const response = await fetch(apiUrl("/forgot/password"), {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({email}),
            })

            if (!response.ok) {
                // 429 (trop de demandes) ou erreur serveur : afficher le message de l'API
                setError(await readApiError(response, "Une erreur s'est produite. Veuillez réessayer."))
                return
            }

            setIsSuccess(true)
        } catch (err) {
            console.error("Erreur lors de l'envoi de l'email:", err)
            setError("Une erreur s'est produite. Veuillez réessayer.")
        } finally {
            setIsLoading(false)
        }
    }

    if (isSuccess) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <div className="relative w-full max-w-md">
                    <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm text-center">
                        <CardContent className="p-8">
                            <div
                                className="w-16 h-16 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                                <CheckCircle className="h-8 w-8 text-green-400"/>
                            </div>

                            <h2 className="text-2xl font-bold text-white mb-4">Email envoyé !</h2>

                            <p className="text-gray-400 mb-6">
                                Nous avons envoyé un lien de réinitialisation à <strong
                                className="text-white">{email}</strong>
                            </p>

                            <div className="space-y-4 text-sm text-gray-400">
                                <p>• Vérifiez votre boîte de réception</p>
                                <p>• Pensez à regarder dans vos spams</p>
                                <p>• Le lien expire dans 24 heures</p>
                            </div>

                            <div className="mt-8 space-y-3">
                                <Button
                                    onClick={() => {
                                        setIsSuccess(false)
                                        setEmail("")
                                    }}
                                    variant="outline"
                                    className="w-full border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-white bg-transparent"
                                >
                                    Renvoyer l&apos;email
                                </Button>

                                <Link href="/login">
                                    <Button className="w-full bg-yellow-400 text-black hover:bg-yellow-500">Retour à la
                                        connexion</Button>
                                </Link>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        )
    }

    return (
        <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
            <div className="relative w-full max-w-md">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardHeader className="text-center pb-6">
                        <div className="flex justify-center mb-4">
                            <Image src="/cmp_records_logo.jpg" alt="CMP Records" width={120} height={40}
                                   className="h-12 w-auto"/>
                        </div>
                        <CardTitle className="text-2xl font-bold text-white">Mot de passe oublié</CardTitle>
                        <CardDescription className="text-gray-400">
                            Entrez votre adresse email pour recevoir un lien de réinitialisation
                        </CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        {/* Message d'erreur */}
                        {error && (
                            <div
                                className="bg-red-900/50 border border-red-700 text-red-200 px-4 py-3 rounded-lg flex items-center">
                                <AlertCircle className="h-5 w-5 mr-2 flex-shrink-0"/>
                                {error}
                            </div>
                        )}

                        <form onSubmit={handleSubmit} className="space-y-6">
                            <div className="space-y-2">
                                <Label htmlFor="email" className="text-gray-300">
                                    Adresse email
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
                                <p className="text-sm text-gray-500">
                                    Nous vous enverrons un lien pour réinitialiser votre mot de passe
                                </p>
                            </div>

                            <Button
                                type="submit"
                                className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                disabled={isLoading}
                            >
                                {isLoading ? (
                                    <>
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin"/>
                                        Envoi en cours...
                                    </>
                                ) : (
                                    <>
                                        <Mail className="mr-2 h-4 w-4"/>
                                        Envoyer le lien
                                    </>
                                )}
                            </Button>
                        </form>

                        <div className="text-center space-y-4">
                            <div className="relative">
                                <div className="absolute inset-0 flex items-center">
                                    <div className="w-full border-t border-gray-700"></div>
                                </div>
                                <div className="relative flex justify-center text-sm">
                                    <span className="bg-gray-900 px-2 text-gray-400">ou</span>
                                </div>
                            </div>

                            <div className="space-y-2">
                                <p className="text-gray-400 text-sm">Vous vous souvenez de votre mot de passe ?</p>
                                <Link href="/login"
                                      className="text-yellow-400 hover:text-yellow-300 transition-colors font-semibold">
                                    Se connecter
                                </Link>
                            </div>

                            <div className="space-y-2">
                                <p className="text-gray-400 text-sm">Pas encore de compte ?</p>
                                <Link
                                    href="/register"
                                    className="text-yellow-400 hover:text-yellow-300 transition-colors font-semibold"
                                >
                                    Créer un compte
                                </Link>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
