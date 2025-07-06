import Link from "next/link"
import { Music, Mic, Headphones, Users, Calendar, Star, Play, Phone, Mail, MapPin } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
export default function HomePage() {
    return (
        <div className="min-h-screen bg-black text-white">
            {/* Hero Section */}
            <section className="py-20 px-4 text-center">
                <div className="container mx-auto">
                    <div className="mb-6 inline-block bg-yellow-400/20 text-yellow-400 border border-yellow-400/30 px-3 py-1 rounded-full text-sm">
                        Studio Professionnel
                    </div>
                    <h1 className="text-5xl md:text-7xl font-bold mb-6 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
                        CMP RECORDS
                    </h1>
                    <p className="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                        Votre studio de rap professionnel. Enregistrement, mixage, mastering et production musicale de haute
                        qualité.
                    </p>
                    <div className="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link href="/booking">
                            <button className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors">
                                Réserver une session
                            </button>
                        </Link>
                    </div>
                </div>
            </section>

            <section className="py-20 px-4 bg-gray-900/50">
                <div className="container mx-auto">
                    <div className="text-center mb-16">
                        <h2 className="text-4xl font-bold mb-4 text-white">Nos Services</h2>
                        <p className="text-gray-400 text-lg max-w-2xl mx-auto">
                            Des services complets pour donner vie à votre vision artistique
                        </p>
                    </div>

                    <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <Card className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Mic className="h-6 w-6 text-yellow-400" />
                                </div>
                                <CardTitle className="text-white">Enregistrement</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Studio d'enregistrement professionnel avec équipement haut de gamme
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ul className="text-gray-300 space-y-2">
                                    <li>• Cabines acoustiques isolées</li>
                                    <li>• Microphones de studio</li>
                                    <li>• Enregistrement multipiste</li>
                                </ul>
                            </CardContent>
                        </Card>

                        <Card className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Headphones className="h-6 w-6 text-yellow-400" />
                                </div>
                                <CardTitle className="text-white">Mixage & Mastering</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Mixage professionnel et mastering pour un son radio-ready
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ul className="text-gray-300 space-y-2">
                                    <li>• Mixage professionnel</li>
                                    <li>• Mastering audio</li>
                                    <li>• Correction et amélioration</li>
                                </ul>
                            </CardContent>
                        </Card>

                        <Card className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Music className="h-6 w-6 text-yellow-400" />
                                </div>
                                <CardTitle className="text-white">Production</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Création d'instrumentales et production musicale complète
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <ul className="text-gray-300 space-y-2">
                                    <li>• Beats sur mesure</li>
                                    <li>• Arrangements musicaux</li>
                                    <li>• Production complète</li>
                                </ul>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </section>

            {/* Stats Section */}
            <section className="py-16 px-4 bg-black">
                <div className="container mx-auto">
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                500+
                            </div>
                            <div className="text-gray-400">Projets réalisés</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                50+
                            </div>
                            <div className="text-gray-400">Artistes accompagnés</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                24/7
                            </div>
                            <div className="text-gray-400">Support disponible</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                5★
                            </div>
                            <div className="text-gray-400">Note moyenne</div>
                        </div>
                    </div>
                </div>
            </section>

            <section className="py-20 px-4 bg-gradient-to-r from-yellow-400/10 to-yellow-600/10">
                <div className="container mx-auto text-center">
                    <h2 className="text-4xl font-bold mb-6 text-white">Prêt à enregistrer votre prochain hit ?</h2>
                    <p className="text-xl text-gray-300 mb-8 max-w-2xl mx-auto">
                        Réservez votre session d'enregistrement dès maintenant et donnez vie à votre musique
                    </p>
                    <Link href="/booking">
                        <button className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors text-lg">
                            Réserver maintenant
                        </button>
                    </Link>
                </div>
            </section>
        </div>
    )
}
