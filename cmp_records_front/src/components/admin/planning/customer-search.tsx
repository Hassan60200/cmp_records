"use client"

import { useId, useMemo, useState } from "react"
import type React from "react"
import { Check, Loader2 } from "lucide-react"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import type { AdminUser } from "@/hooks/useAdminUsers"
import { isAdminUser } from "@/hooks/useAdminUsers"
import { cn } from "@/lib/utils"

const MAX_RESULTS = 8

const normalize = (value: string): string =>
    value
        .normalize("NFD")
        .replace(/[̀-ͯ]/g, "")
        .toLowerCase()
        .trim()

export const userDisplayName = (user: AdminUser): string =>
    [user.firstName, user.lastName].filter(Boolean).join(" ").trim() || user.email

function matches(user: AdminUser, query: string): boolean {
    if (!query) return true
    const haystack = normalize(`${user.firstName} ${user.lastName} ${user.lastName} ${user.firstName} ${user.email} ${user.cellPhone}`)
    return query.split(/\s+/).every((word) => haystack.includes(word))
}

interface CustomerSearchProps {
    users: AdminUser[]
    isLoading: boolean
    error: string | null
    selectedId: number | null
    onSelect: (user: AdminUser) => void
}

/**
 * Recherche du client (GET /admin/users, comptes non supprimés) : champ de recherche + liste filtrée toujours visible
 * (motif « combobox » avec listbox : flèches haut / bas pour parcourir, Entrée pour choisir, clic possible).
 */
export function CustomerSearch({ users, isLoading, error, selectedId, onSelect }: CustomerSearchProps) {
    const id = useId()
    const [query, setQuery] = useState("")
    const [activeIndex, setActiveIndex] = useState(0)

    const results = useMemo(() => {
        const q = normalize(query)
        const found = users.filter((u) => matches(u, q))
        // Client choisi (ex. compte créé depuis le dialogue) en tête, pour qu'il reste visible malgré la limite
        const selected = found.find((u) => u.id === selectedId)
        return (selected ? [selected, ...found.filter((u) => u !== selected)] : found).slice(0, MAX_RESULTS)
    }, [users, query, selectedId])

    const active = results[Math.min(activeIndex, results.length - 1)]
    const optionId = (user: AdminUser) => `${id}-option-${user.id}`

    const onKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === "ArrowDown") {
            e.preventDefault()
            setActiveIndex((i) => Math.min(i + 1, results.length - 1))
        } else if (e.key === "ArrowUp") {
            e.preventDefault()
            setActiveIndex((i) => Math.max(i - 1, 0))
        } else if (e.key === "Enter") {
            // Entrée choisit le client en surbrillance au lieu d'envoyer le formulaire
            e.preventDefault()
            if (active) onSelect(active)
        }
    }

    return (
        <div className="space-y-2">
            <Label htmlFor={`${id}-input`} className="text-gray-300">
                Client *
            </Label>
            <Input
                id={`${id}-input`}
                type="search"
                role="combobox"
                aria-expanded={results.length > 0}
                aria-controls={`${id}-listbox`}
                aria-autocomplete="list"
                aria-activedescendant={active ? optionId(active) : undefined}
                aria-describedby={`${id}-help`}
                autoComplete="off"
                placeholder="Nom, e-mail ou téléphone"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value)
                    setActiveIndex(0)
                }}
                onKeyDown={onKeyDown}
                className="border-gray-600 bg-gray-800/50 text-white focus:border-yellow-400 focus-visible:ring-yellow-400"
            />
            <p id={`${id}-help`} className="text-xs text-gray-400">
                Flèches haut et bas pour parcourir, Entrée pour choisir.
            </p>

            {isLoading && (
                <p role="status" className="flex items-center gap-2 text-sm text-gray-400">
                    <Loader2 className="h-4 w-4 animate-spin text-yellow-400" aria-hidden="true" />
                    Chargement des clients…
                </p>
            )}
            {error && (
                <p role="alert" className="text-sm text-red-300">
                    {error}
                </p>
            )}

            <ul
                id={`${id}-listbox`}
                role="listbox"
                aria-label="Clients correspondants"
                className="max-h-48 overflow-y-auto rounded-md border border-gray-700 bg-gray-900"
            >
                {!isLoading && results.length === 0 && (
                    <li role="presentation" className="px-3 py-2 text-sm text-gray-400">
                        Aucun client ne correspond à « {query} ».
                    </li>
                )}
                {results.map((user) => {
                    const selected = user.id === selectedId
                    return (
                        <li
                            key={user.id}
                            id={optionId(user)}
                            role="option"
                            aria-selected={selected}
                            onMouseDown={(e) => e.preventDefault()} // garder le focus dans le champ de recherche
                            onClick={() => onSelect(user)}
                            className={cn(
                                "flex cursor-pointer items-center gap-2 px-3 py-2 text-sm",
                                user === active && "bg-gray-800 outline-2 -outline-offset-2 outline-yellow-400",
                                selected && "text-yellow-300",
                            )}
                        >
                            <Check className={cn("h-4 w-4 shrink-0", selected ? "opacity-100" : "opacity-0")} aria-hidden="true" />
                            <span className="min-w-0 flex-1">
                                <span className="block truncate font-medium">
                                    {userDisplayName(user)}
                                    {isAdminUser(user) && <span className="ml-2 text-xs text-gray-400">(administrateur)</span>}
                                </span>
                                <span className="block truncate text-xs text-gray-400">
                                    {user.email}
                                    {user.cellPhone ? ` · ${user.cellPhone}` : ""}
                                </span>
                            </span>
                        </li>
                    )
                })}
            </ul>
        </div>
    )
}
