import type { NextConfig } from "next";

// lucide-react fait partie des paquets optimisés par défaut (optimizePackageImports) : rien à déclarer.
const nextConfig: NextConfig = {
    compiler: {
        removeConsole: process.env.NODE_ENV === 'production'
    },
    // Redirections HTTP (307) avant tout rendu : un redirect() dans la page ne s'exécuterait qu'après la garde
    // d'accès client du layout (admin ou espace client).
    async redirects() {
        return [
            // Ancienne adresse du tableau de bord admin, désormais sur /admin
            { source: "/admin/charts", destination: "/admin", permanent: false },
            // Ancien profil (profil + réservations), désormais dans l'espace client
            { source: "/profile", destination: "/account/profile", permanent: false },
            // Pas de page d'accueil propre à l'espace client
            { source: "/account", destination: "/account/bookings", permanent: false },
        ]
    },
}
export default nextConfig;
