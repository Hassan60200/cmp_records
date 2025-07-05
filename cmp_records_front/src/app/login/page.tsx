"use client"

import Image from "next/image"
import Link from "next/link"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Eye, EyeOff, Music, ArrowLeft } from "lucide-react"
import { useState } from "react"

export default function LoginPage() {
    const [showPassword, setShowPassword] = useState(false)

    return (
        <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
            {/* Background gradient */}
            <div className="absolute inset-0 bg-gradient-to-br from-black via-gray-900 to-black opacity-90"></div>

            {/* Retour à l'accueil */}
            <Link
                href="/"
                className="absolute top-6 left-6 flex items-center text-gray-400 hover:text-yellow-400 transition-colors z-10"
            >
                <ArrowLeft className="h-4 w-4 mr-2" />
                Retour à l'accueil
            </Link>

            <div className="relative w-full max-w-md">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardHeader className="text-center pb-6">
                        <div className="flex justify-center mb-4">
                            <Image src="/cmp_records_logo.jpg" alt="CMP Records" width={120} height={40} className="h-12 w-auto" />
                        </div>
                        <CardTitle className="text-2xl font-bold text-white">Connexion</CardTitle>
                        <CardDescription className="text-gray-400">Connectez-vous à votre compte CMP Records</CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        <form className="space-y-4">
                            <div className="space-y-2">
                                <Label htmlFor="email" className="text-gray-300">
                                    Email
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    placeholder="votre@email.com"
                                    className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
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
                                        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 pr-10"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword(!showPassword)}
                                        className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 transition-colors"
                                    >
                                        {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                    </button>
                                </div>
                            </div>

                            <div className="flex items-center justify-between">
                                <div className="flex items-center space-x-2">
                                    <input
                                        id="remember"
                                        type="checkbox"
                                        className="rounded border-gray-600 bg-gray-800 text-yellow-400 focus:ring-yellow-400"
                                    />
                                    <Label htmlFor="remember" className="text-sm text-gray-400">
                                        Se souvenir de moi
                                    </Label>
                                </div>
                                <Link
                                    href="/forgot-password"
                                    className="text-sm text-yellow-400 hover:text-yellow-300 transition-colors"
                                >
                                    Mot de passe oublié ?
                                </Link>
                            </div>

                            <Button className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold">
                                <Music className="mr-2 h-4 w-4" />
                                Se connecter
                            </Button>
                        </form>
                        <div className="text-center">
                            <p className="text-gray-400">
                                Pas encore de compte ?{" "}
                                <Link
                                    href="/register"
                                    className="text-yellow-400 hover:text-yellow-300 transition-colors font-semibold"
                                >
                                    S'inscrire
                                </Link>
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
