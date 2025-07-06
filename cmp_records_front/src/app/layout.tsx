import type React from "react"
import type { Metadata } from "next"
import { Inter } from "next/font/google"
import "./globals.css"
import NavBar from "@/app/components/navbar/page";
import Footer from "@/app/components/footer/page";
import AlertPage from "@/app/components/alert/page";

const inter = Inter({
    subsets: ["latin"],
    variable: "--font-inter",
    display: "swap",
})

export const metadata: Metadata = {
    title: "CMP Records - Studio de Rap Professionnel",
    description:
        "Studio d'enregistrement professionnel spécialisé dans le rap. Enregistrement, mixage, mastering et production musicale de haute qualité.",
    keywords: "studio rap, enregistrement, mixage, mastering, production musicale, Paris",
}

export default function RootLayout({
                                       children,
                                   }: Readonly<{
    children: React.ReactNode;
}>) {
    return (
        <html lang="fr">
        <body
            className={`${inter.variable} ${inter.variable} antialiased header`}
        >
        <NavBar />
        <AlertPage />
        {children}
        <Footer />
        </body>
        </html>
    );
}
