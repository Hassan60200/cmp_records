import type { NextConfig } from "next";

// lucide-react fait partie des paquets optimisés par défaut (optimizePackageImports) : rien à déclarer.
const nextConfig: NextConfig = {
    compiler: {
        removeConsole: process.env.NODE_ENV === 'production'
    },
    // Ancienne adresse du tableau de bord admin, désormais sur /admin. Redirection HTTP (307) avant tout rendu :
    // un redirect() dans la page ne s'exécuterait qu'après la garde d'accès du layout admin (composant client).
    async redirects() {
        return [{ source: "/admin/charts", destination: "/admin", permanent: false }]
    },
}
export default nextConfig;
