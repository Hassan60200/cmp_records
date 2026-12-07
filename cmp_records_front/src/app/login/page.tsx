"use client"

import { apiFetch, readApiError } from "@/lib/api"
import {useState} from "react"
import {useRouter} from "next/navigation"
import Link from "next/link"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Alert, AlertDescription} from "@/components/ui/alert"
import {Eye, EyeOff, Loader2, Mail, Lock, AlertCircle, CheckCircle} from 'lucide-react'
import {useAuth} from "@/hooks/useAuth"
import type {User} from "@/hooks/useAuth"

export default function LoginPage() {
    const router = useRouter()
    const {login} = useAuth()
    const [formData, setFormData] = useState({
        email: "",
        password: "",
    })
    const [showPassword, setShowPassword] = useState(false)
    const [isLoading, setIsLoading] = useState(false)
    const [error, setError] = useState("")
    const [success, setSuccess] = useState("")

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setIsLoading(true)
        setError("")
        setSuccess("")

        try {
            // Le back pose le JWT dans le cookie HttpOnly BEARER et ne renvoie que l'utilisateur.
            // auth: false : un 401 ici signifie « identifiants invalides », pas « session expirée »
            const response = await apiFetch("/api/login", {
                method: "POST",
                auth: false,
                body: JSON.stringify({
                    email: formData.email,
                    password: formData.password,
                }),
            })

            if (!response.ok) {
                // 401 identifiants invalides, 403 origine refusée, 429 trop de tentatives : message de l'API
                setError(await readApiError(response, "Email ou mot de passe incorrect"))
                return
            }

            const data: { user?: User } = await response.json()
            if (data.user) {
                setSuccess("Connexion réussie ! Redirection en cours...")

                // Utiliser la fonction login du hook useAuth
                await login(data.user)
                router.push("/account/profile")
                router.refresh()
            } else {
                setError("Réponse inattendue du serveur. Veuillez réessayer.")
            }
        } catch (error) {
            console.error("Erreur de connexion:", error)
            setError("Erreur de connexion. Veuillez réessayer.")
        } finally {
            setIsLoading(false)
        }
    }

    const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const {name, value} = e.target
        setFormData((prev) => ({
            ...prev,
            [name]: value,
        }))
        // Effacer les messages d'erreur quand l'utilisateur tape
        if (error) setError("")
        if (success) setSuccess("")
    }

    return (
        <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
            <div className="w-full max-w-md">
                <div className="text-center mb-8">
                    <h1 className="text-gray-400 mt-2">Accédez à votre espace CMP Records</h1>
                </div>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="space-y-1">
                        <CardTitle className="text-2xl text-center text-white">Se connecter</CardTitle>
                        <CardDescription className="text-center text-gray-400">
                            Entrez vos identifiants pour accéder à votre compte
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            {/* Messages d'erreur et de succès */}
                            {error && (
                                <Alert className="border-red-700 bg-red-900/50">
                                    <AlertCircle className="h-4 w-4 text-red-400"/>
                                    <AlertDescription className="text-red-200">{error}</AlertDescription>
                                </Alert>
                            )}

                            {success && (
                                <Alert className="border-green-700 bg-green-900/50">
                                    <CheckCircle className="h-4 w-4 text-green-400"/>
                                    <AlertDescription className="text-green-200">{success}</AlertDescription>
                                </Alert>
                            )}

                            {/* Email */}
                            <div className="space-y-2">
                                <Label htmlFor="email" className="text-gray-300">
                                    Email
                                </Label>
                                <div className="relative">
                                    <Mail
                                        className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400"/>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value={formData.email}
                                        onChange={handleInputChange}
                                        required
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pl-10"
                                        placeholder="votre@email.com"
                                        disabled={isLoading}
                                    />
                                </div>
                            </div>

                            {/* Mot de passe */}
                            <div className="space-y-2">
                                <Label htmlFor="password" className="text-gray-300">
                                    Mot de passe
                                </Label>
                                <div className="relative">
                                    <Lock
                                        className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400"/>
                                    <Input
                                        id="password"
                                        name="password"
                                        type={showPassword ? "text" : "password"}
                                        value={formData.password}
                                        onChange={handleInputChange}
                                        required
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pl-10 pr-10"
                                        placeholder="Votre mot de passe"
                                        disabled={isLoading}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword(!showPassword)}
                                        className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                        disabled={isLoading}
                                    >
                                        {showPassword ? <EyeOff className="h-4 w-4"/> : <Eye className="h-4 w-4"/>}
                                    </button>
                                </div>
                            </div>

                            {/* Lien mot de passe oublié */}
                            <div className="text-right">
                                <Link
                                    href="/forgot-password"
                                    className="text-sm text-yellow-400 hover:text-yellow-300 transition-colors"
                                >
                                    Mot de passe oublié ?
                                </Link>
                            </div>

                            {/* Bouton de connexion */}
                            <Button
                                type="submit"
                                className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                disabled={isLoading}
                            >
                                {isLoading ? (
                                    <>
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin"/>
                                        Connexion en cours...
                                    </>
                                ) : (
                                    "Se connecter"
                                )}
                            </Button>
                        </form>

                        {/* Lien d'inscription */}
                        <div className="mt-6 text-center">
                            <p className="text-gray-400">
                                Pas encore de compte ?{" "}
                                <Link href="/register"
                                      className="text-yellow-400 hover:text-yellow-300 transition-colors font-medium">
                                    S&apos;inscrire
                                </Link>
                            </p>
                        </div>

                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
