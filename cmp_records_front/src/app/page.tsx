import type { Metadata } from "next"
import Link from "next/link"
import Image from "next/image"
import {Music, Mic, Headphones} from "lucide-react"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Badge} from "@/components/ui/badge"
import { AccountDeletedNotice } from "@/components/account/account-deleted-notice"

// Accueil : titre complet, sans le suffixe du modèle
export const metadata: Metadata = {
    title: { absolute: "CMP Records - Studio de Rap Professionnel" },
    description:
        "Studio d'enregistrement professionnel spécialisé dans le rap à Paris : enregistrement, mixage, mastering et production. Réservez votre séance en ligne.",
}

export default function HomePage() {
    return (
        <div className="min-h-screen bg-black text-white">
            <AccountDeletedNotice />
            <section className="relative py-20 px-4 text-center overflow-hidden">
                <div className="container mx-auto relative z-10">
                    <div
                        className="mb-6 inline-block bg-yellow-400/20 text-yellow-400 border border-yellow-400/30 px-3 py-1 rounded-full text-sm">
                        Studio Professionnel
                    </div>
                    <h1 className="text-5xl md:text-7xl font-bold mb-6 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
                        CMP RECORDS
                    </h1>
                    <p className="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                        Votre studio de rap professionnel. Enregistrement, mixage, mastering et production musicale de
                        haute
                        qualité.
                    </p>
                    <div className="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link href="/booking">
                            <button
                                className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors">
                                Réserver une session
                            </button>
                        </Link>
                    </div>
                </div>
            </section>

            {/* Services Section */}
            <section className="py-20 px-4 bg-gray-900/50">
                <div className="container mx-auto">
                    <div className="text-center mb-16">
                        <h2 className="text-4xl font-bold mb-4 text-white">Nos Services</h2>
                        <p className="text-gray-400 text-lg max-w-2xl mx-auto">
                            Des services complets pour donner vie à votre vision artistique
                        </p>
                    </div>
                    <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <Card
                            className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div
                                    className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Mic className="h-6 w-6 text-yellow-400"/>
                                </div>
                                <CardTitle className="text-white">Enregistrement</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Studio d&apos;enregistrement professionnel avec équipement haut de gamme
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
                        <Card
                            className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div
                                    className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Headphones className="h-6 w-6 text-yellow-400"/>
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
                        <Card
                            className="bg-gray-800/50 border-gray-700 hover:border-yellow-400/50 transition-all duration-300">
                            <CardHeader>
                                <div
                                    className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4">
                                    <Music className="h-6 w-6 text-yellow-400"/>
                                </div>
                                <CardTitle className="text-white">Production</CardTitle>
                                <CardDescription className="text-gray-400">
                                    Création d&apos;instrumentales et production musicale complète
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

            <section className="py-20 px-4 bg-black">
                <div className="container mx-auto">
                    <div className="grid lg:grid-cols-2 gap-12 items-center">
                        <div className="space-y-6">
                            <Badge className="bg-yellow-400/20 text-yellow-400 border-yellow-400/30">Excellence</Badge>
                            <h2 className="text-4xl font-bold text-white">Des artistes de talent nous font
                                confiance</h2>
                            <p className="text-gray-300 text-lg leading-relaxed">
                                Chez CMP Records, nous accompagnons les artistes les plus prometteurs de la scène rap.
                                Notre studio
                                professionnel et notre expertise technique permettent à chaque artiste d&apos;exprimer
                                pleinement son
                                potentiel créatif.
                            </p>
                            <div className="space-y-4">
                                <div className="flex items-center space-x-3">
                                    <div className="w-2 h-2 bg-yellow-400 rounded-full"></div>
                                    <span className="text-gray-300">Accompagnement personnalisé</span>
                                </div>
                                <div className="flex items-center space-x-3">
                                    <div className="w-2 h-2 bg-yellow-400 rounded-full"></div>
                                    <span className="text-gray-300">Qualité sonore exceptionnelle</span>
                                </div>
                                <div className="flex items-center space-x-3">
                                    <div className="w-2 h-2 bg-yellow-400 rounded-full"></div>
                                    <span className="text-gray-300">Environnement créatif inspirant</span>
                                </div>
                            </div>
                        </div>

                        <div className="relative">
                            <div className="relative overflow-hidden rounded-2xl">
                                <Image
                                    src="/cmp-records_jolo.jpg"
                                    alt="Artiste CMP Records en studio"
                                    width={500}
                                    height={200}
                                    className="object-cover"
                                />
                                <div className="absolute inset-0 bg-gradient-to-t from-black/30 to-transparent"></div>
                            </div>
                            <div
                                className="absolute -bottom-6 -right-6 w-24 h-24 bg-yellow-400 rounded-full flex items-center justify-center">
                                <Music className="h-12 w-12 text-black"/>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Stats Section */}
            <section className="py-16 px-4 bg-gray-900/30">
                <div className="container mx-auto">
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                        <div className="group">
                            <div
                                className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                500+
                            </div>
                            <div className="text-gray-400">Projets réalisés</div>
                        </div>
                        <div className="group">
                            <div
                                className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                50+
                            </div>
                            <div className="text-gray-400">Artistes accompagnés</div>
                        </div>
                        <div className="group">
                            <div
                                className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                24/7
                            </div>
                            <div className="text-gray-400">Support disponible</div>
                        </div>
                        <div className="group">
                            <div
                                className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                5★
                            </div>
                            <div className="text-gray-400">Note moyenne</div>
                        </div>
                    </div>
                </div>
            </section>

            {/* CTA Section */}
            <section className="py-20 px-4 bg-gradient-to-r from-yellow-400/10 to-yellow-600/10">
                <div className="container mx-auto text-center">
                    <h2 className="text-4xl font-bold mb-6 text-white">Prêt à enregistrer votre prochain hit ?</h2>
                    <p className="text-xl text-gray-300 mb-8 max-w-2xl mx-auto">
                        Réservez votre session d&apos;enregistrement dès maintenant et donnez vie à votre musique
                    </p>
                    <Link href="/booking">
                        <button
                            className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors text-lg">
                            Réserver maintenant
                        </button>
                    </Link>
                </div>
            </section>
        </div>
    )
}
