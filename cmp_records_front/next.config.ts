import type { NextConfig } from "next";

// lucide-react fait partie des paquets optimisés par défaut (optimizePackageImports) : rien à déclarer.
const nextConfig: NextConfig = {
    compiler: {
        removeConsole: process.env.NODE_ENV === 'production'
    }
}
export default nextConfig;
