"use client"

import { useCallback, useSyncExternalStore } from "react"

/**
 * Vrai si la media query correspond (ex. "(max-width: 767px)"). Rendu serveur et premier rendu : `serverValue`
 * (false par défaut), puis valeur réelle du navigateur, mise à jour à chaque changement.
 */
export function useMediaQuery(query: string, serverValue = false): boolean {
    const subscribe = useCallback(
        (onChange: () => void) => {
            const list = window.matchMedia(query)
            list.addEventListener("change", onChange)
            return () => list.removeEventListener("change", onChange)
        },
        [query],
    )
    return useSyncExternalStore(
        subscribe,
        () => window.matchMedia(query).matches,
        () => serverValue,
    )
}

const noopSubscribe = () => () => {}

/** Faux au rendu serveur, vrai une fois monté dans le navigateur (portails vers document.body). */
export function useIsClient(): boolean {
    return useSyncExternalStore(
        noopSubscribe,
        () => true,
        () => false,
    )
}
