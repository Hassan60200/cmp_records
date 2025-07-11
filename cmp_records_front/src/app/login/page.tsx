"use client"

import type React from "react"
import {useState} from "react"
import Image from "next/image"
import Link from "next/link"
import {useRouter} from "next/navigation"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Separator} from "@/components/ui/separator"
import {Eye, EyeOff, Music, ArrowLeft, Loader2} from "lucide-react"
import {jwtDecode} from "jwt-decode"
import {useAuth} from "@/hooks/useAuth"

interface JwtPayload {
    username: string
    exp: number

    [key: string]: any
}

export default function LoginPage() {
    const [email, setEmail] = useState("")
    const [password, setPassword] = useState("")
    const [showPassword, setShowPassword] = useState(false)
    const [isLoading, setIsLoading] = useState(false)
    const [error, setError] = useState("")

    const router = useRouter()
    const {login} = useAuth()

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError("")
        setIsLoading(true)

        try {
            const response = await fetch("https://127.0.0.1:8000/api/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({email, password}),
            })

            const data = await response.json()

            if (response.ok) {
                const token = data.token
                const decoded = jwtDecode<JwtPayload>(token)

                // Utiliser le hook d'authentification
                login(token, decoded.username)

                // Redirection après un court délai
                setTimeout(() => {
                    window.location.href = "/"
                }, 1000)
            } else {
                setError(data.message || "Erreur de connexion")
            }
        } catch (err) {
            setError("Erreur de connexion au serveur")
        } finally {
            setIsLoading(false)
        }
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
                        <CardTitle className="text-2xl font-bold text-white">Connexion</CardTitle>
                        <CardDescription className="text-gray-400">Connectez-vous à votre compte CMP
                            Records</CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        {error && (
                            <div
                                className="bg-red-900/50 border border-red-700 text-red-200 px-4 py-3 rounded-lg">{error}</div>
                        )}

                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="space-y-2">
                                <Label htmlFor="email" className="text-gray-300">
                                    Email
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
                                <Label htmlFor="password" className="text-gray-300">
                                    Mot de passe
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

                            <div className="flex items-center justify-end">
                                <Link
                                    href="/forgot-password"
                                    className="text-sm text-yellow-400 hover:text-yellow-300 transition-colors"
                                >
                                    Mot de passe oublié ?
                                </Link>
                            </div>

                            <Button
                                type="submit"
                                className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                                disabled={isLoading}
                            >
                                {isLoading ? (
                                    <>
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin"/>
                                        Connexion...
                                    </>
                                ) : (
                                    <>
                                        <Music className="mr-2 h-4 w-4"/>
                                        Se connecter
                                    </>
                                )}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
