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

                        <div className="space-y-3">
                            <Button
                                variant="outline"
                                className="w-full border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-white bg-transparent"
                            >
                                <svg className="mr-2 h-4 w-4" viewBox="0 0 24 24">
                                    <path
                                        fill="currentColor"
                                        d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                    />
                                    <path
                                        fill="currentColor"
                                        d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                    />
                                    <path
                                        fill="currentColor"
                                        d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                    />
                                    <path
                                        fill="currentColor"
                                        d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                    />
                                </svg>
                                Continuer avec Google
                            </Button>

                            <Button
                                variant="outline"
                                className="w-full border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-white bg-transparent"
                            >
                                <svg className="mr-2 h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                </svg>
                                Continuer avec Facebook
                            </Button>
                        </div>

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
