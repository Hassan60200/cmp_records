"use client"

import Link from "next/link"
import { usePathname } from "next/navigation"
import { ACCOUNT_NAV_ITEMS, isActivePath } from "@/lib/account-navigation"
import { cn } from "@/lib/utils"

/** Navigation de l'espace client : colonne sur desktop, rangée défilante sur mobile. */
export function AccountSidebarNav() {
    const pathname = usePathname()

    return (
        <nav aria-label="Mon compte">
            <p className="mb-3 hidden text-xs font-semibold uppercase tracking-wide text-gray-500 md:block">
                Mon compte
            </p>
            <ul className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 md:mx-0 md:flex-col md:overflow-visible md:px-0">
                {ACCOUNT_NAV_ITEMS.map((item) => {
                    const active = isActivePath(pathname, item.href)
                    return (
                        <li key={item.href} className="shrink-0">
                            <Link
                                href={item.href}
                                aria-current={active ? "page" : undefined}
                                className={cn(
                                    "flex items-center gap-3 rounded-lg border px-3 py-2 text-sm transition-colors outline-none",
                                    "focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black",
                                    active
                                        ? "border-yellow-400/40 bg-yellow-400/10 text-yellow-400"
                                        : "border-gray-800 text-gray-300 hover:border-gray-700 hover:bg-gray-900 hover:text-white",
                                )}
                            >
                                <item.icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span className="flex flex-col">
                                    <span className="font-medium">{item.label}</span>
                                    <span className="hidden text-xs text-gray-500 md:block">{item.description}</span>
                                </span>
                            </Link>
                        </li>
                    )
                })}
            </ul>
        </nav>
    )
}
