import type React from "react"
import type { Metadata } from "next"
import "./globals.css"
import {DynamicNavbar} from "@/app/components/navbar/page";
import Footer from "@/app/components/footer/page";
// import AlertPage from "@/app/components/alert/page";
import { AuthProvider } from "@/hooks/useAuth";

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
            className={` antialiased header`}
        >
        <AuthProvider>
            <DynamicNavbar />
            {/*<AlertPage />*/}
            {children}
            <Footer />
        </AuthProvider>
        </body>
        </html>
    );
}
