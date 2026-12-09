// Structure de navigation de l'espace admin : barre latérale, fil d'Ariane et titre de l'en-tête.
import {
    CalendarCheck,
    CalendarRange,
    Clock,
    CreditCard,
    LayoutDashboard,
    Mail,
    Music,
    Users,
} from "lucide-react"
import type { LucideIcon } from "lucide-react"

export const ADMIN_HOME = "/admin"

/** Compteur affiché à côté d'un lien (voir useAdminCounters). */
export type AdminCounterKey = "todayBookings" | "unreadMessages"

export type AdminNavItem =
    | {
          status: "available"
          label: string
          href: string
          icon: LucideIcon
          /** Titre de la page, affiché en h1 dans l'en-tête */
          title: string
          counter?: AdminCounterKey
      }
    | {
          // Page pas encore créée : affichée grisée avec la mention « bientôt », sans lien
          status: "soon"
          label: string
          icon: LucideIcon
      }

export interface AdminNavGroup {
    id: string
    label: string
    items: AdminNavItem[]
}

export const ADMIN_NAV_GROUPS: AdminNavGroup[] = [
    {
        id: "pilotage",
        label: "Pilotage",
        items: [
            { status: "available", label: "Tableau de bord", href: ADMIN_HOME, icon: LayoutDashboard, title: "Tableau de bord" },
            { status: "available", label: "Planning", href: "/admin/planning", icon: CalendarRange, title: "Planning du studio" },
        ],
    },
    {
        id: "studio",
        label: "Studio",
        items: [
            {
                status: "available",
                label: "Réservations",
                href: "/admin/bookings",
                icon: CalendarCheck,
                title: "Gestion des réservations",
                counter: "todayBookings",
            },
            {
                status: "available",
                label: "Disponibilités",
                href: "/admin/availability",
                icon: Clock,
                title: "Horaires et fermetures",
            },
            {
                status: "available",
                label: "Services",
                href: "/admin/services",
                icon: Music,
                title: "Services et tarifs",
            },
        ],
    },
    {
        id: "clients",
        label: "Clients",
        items: [
            { status: "available", label: "Utilisateurs", href: "/admin/users", icon: Users, title: "Gestion des utilisateurs" },
            {
                status: "available",
                label: "Messages",
                href: "/admin/messages",
                icon: Mail,
                title: "Gestion des messages",
                counter: "unreadMessages",
            },
        ],
    },
    {
        id: "finances",
        label: "Finances",
        items: [
            { status: "available", label: "Paiements", href: "/admin/payments", icon: CreditCard, title: "Gestion des paiements" },
        ],
    },
]

type AvailableNavItem = Extract<AdminNavItem, { status: "available" }>

const AVAILABLE_ITEMS: AvailableNavItem[] = ADMIN_NAV_GROUPS.flatMap((group) =>
    group.items.filter((item): item is AvailableNavItem => item.status === "available"),
)

const stripTrailingSlash = (pathname: string): string =>
    pathname.length > 1 ? pathname.replace(/\/+$/, "") : pathname

/** Lien actif : correspondance exacte pour l'accueil, sinon la page et ses sous-pages. */
export function isAdminNavItemActive(href: string, pathname: string): boolean {
    const path = stripTrailingSlash(pathname)
    if (href === ADMIN_HOME) return path === ADMIN_HOME
    return path === href || path.startsWith(`${href}/`)
}

const findItem = (href: string): AvailableNavItem | undefined => AVAILABLE_ITEMS.find((item) => item.href === href)

/** Titre de la page courante (h1 de l'en-tête). */
export function getAdminPageTitle(pathname: string): string {
    const path = stripTrailingSlash(pathname)
    const exact = findItem(path)
    if (exact) return exact.title
    const parent = AVAILABLE_ITEMS.filter((item) => item.href !== ADMIN_HOME && path.startsWith(`${item.href}/`))[0]
    return parent?.title ?? "Administration"
}

export interface AdminBreadcrumb {
    label: string
    href: string
}

/**
 * Fil d'Ariane dérivé de l'URL : « Administration » puis un élément par segment après /admin
 * (libellé de la navigation s'il existe, sinon le segment brut). Le dernier élément est la page courante.
 */
export function getAdminBreadcrumbs(pathname: string): AdminBreadcrumb[] {
    const segments = stripTrailingSlash(pathname).split("/").filter(Boolean)
    const crumbs: AdminBreadcrumb[] = [{ label: "Administration", href: ADMIN_HOME }]
    let href = ADMIN_HOME
    for (const segment of segments.slice(1)) {
        href = `${href}/${segment}`
        let label = segment
        try {
            label = decodeURIComponent(segment)
        } catch {
            // Segment mal encodé : affiché tel quel
        }
        crumbs.push({ label: findItem(href)?.label ?? label, href })
    }
    return crumbs
}
