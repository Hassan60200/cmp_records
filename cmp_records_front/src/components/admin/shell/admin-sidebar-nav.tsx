"use client"

import Link from "next/link"
import { usePathname } from "next/navigation"
import { Badge } from "@/components/ui/badge"
import { Separator } from "@/components/ui/separator"
import type { AdminCounters } from "@/hooks/useAdminCounters"
import { ADMIN_NAV_GROUPS, isAdminNavItemActive } from "@/lib/admin-navigation"
import type { AdminCounterKey } from "@/lib/admin-navigation"
import { cn } from "@/lib/utils"

const COUNTER_LABELS: Record<AdminCounterKey, (count: number) => string> = {
    todayBookings: (n) => `${n} réservation${n > 1 ? "s" : ""} aujourd'hui`,
    unreadMessages: (n) => `${n} message${n > 1 ? "s" : ""} non lu${n > 1 ? "s" : ""}`,
}

const formatCount = (count: number): string => (count > 99 ? "99+" : String(count))

const itemBase =
    "relative flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-gray-950"

/**
 * Liens de l'espace admin, groupés. Partagé par la barre latérale (desktop, repliable en icônes seules)
 * et le tiroir mobile. `collapsed` : libellés masqués visuellement mais lus par les lecteurs d'écran.
 */
export function AdminSidebarNav({
    counters,
    collapsed = false,
    onNavigate,
    idPrefix,
}: {
    counters: AdminCounters
    collapsed?: boolean
    onNavigate?: () => void
    /** Préfixe des id de titres de groupe : la navigation est rendue deux fois (desktop et mobile) */
    idPrefix: string
}) {
    const pathname = usePathname()

    return (
        <nav aria-label="Navigation de l'administration" className="flex flex-col gap-4">
            {ADMIN_NAV_GROUPS.map((group, index) => {
                const headingId = `${idPrefix}-nav-group-${group.id}`
                return (
                    <div key={group.id} className="flex flex-col gap-1">
                        {collapsed && index > 0 && <Separator className="mb-2 bg-gray-800" />}
                        <p
                            id={headingId}
                            className={cn(
                                "px-3 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-500",
                                collapsed && "sr-only",
                            )}
                        >
                            {group.label}
                        </p>
                        <ul aria-labelledby={headingId} className="flex flex-col gap-1">
                            {group.items.map((item) => {
                                const Icon = item.icon

                                if (item.status === "soon") {
                                    return (
                                        <li key={item.label}>
                                            <span
                                                aria-disabled="true"
                                                title={collapsed ? `${item.label} (bientôt)` : undefined}
                                                className={cn(
                                                    itemBase,
                                                    "cursor-not-allowed text-gray-600",
                                                    collapsed && "justify-center px-0",
                                                )}
                                            >
                                                <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                                                <span className={cn("flex-1 truncate", collapsed && "sr-only")}>
                                                    {item.label}
                                                </span>
                                                <Badge
                                                    variant="outline"
                                                    className={cn(
                                                        "border-gray-700 px-1.5 py-0 text-[10px] font-normal text-gray-500",
                                                        collapsed && "sr-only",
                                                    )}
                                                >
                                                    bientôt
                                                </Badge>
                                            </span>
                                        </li>
                                    )
                                }

                                const active = isAdminNavItemActive(item.href, pathname)
                                const count = item.counter ? counters[item.counter] : null
                                const showCount = item.counter !== undefined && count !== null && count > 0
                                const countLabel = showCount && item.counter ? COUNTER_LABELS[item.counter](count) : null

                                return (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            onClick={onNavigate}
                                            aria-current={active ? "page" : undefined}
                                            title={collapsed ? (countLabel ? `${item.label} (${countLabel})` : item.label) : undefined}
                                            className={cn(
                                                itemBase,
                                                active
                                                    ? "bg-yellow-400/10 font-medium text-yellow-400"
                                                    : "text-gray-300 hover:bg-gray-800 hover:text-white",
                                                collapsed && "justify-center px-0",
                                            )}
                                        >
                                            {active && (
                                                <span
                                                    aria-hidden="true"
                                                    className="absolute inset-y-1 left-0 w-0.5 rounded-full bg-yellow-400"
                                                />
                                            )}
                                            <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                                            <span className={cn("flex-1 truncate", collapsed && "sr-only")}>{item.label}</span>
                                            {showCount && count !== null && (
                                                <>
                                                    <Badge
                                                        aria-hidden="true"
                                                        className={cn(
                                                            "bg-yellow-400 px-1.5 py-0 text-[10px] text-black",
                                                            collapsed && "absolute -top-1 right-0.5 min-w-4 justify-center px-1",
                                                        )}
                                                    >
                                                        {formatCount(count)}
                                                    </Badge>
                                                    <span className="sr-only">, {countLabel}</span>
                                                </>
                                            )}
                                        </Link>
                                    </li>
                                )
                            })}
                        </ul>
                    </div>
                )
            })}
        </nav>
    )
}
