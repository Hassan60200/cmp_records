// Message « compte supprimé » affiché une fois sur l'accueil après DELETE /api/me : la suppression se termine par
// un rechargement complet de la page (état React perdu), le signal passe donc par sessionStorage (onglet courant
// seulement, effacé dès sa lecture).
const ACCOUNT_DELETED_KEY = "accountDeleted"

export function rememberAccountDeleted(): void {
    try {
        window.sessionStorage.setItem(ACCOUNT_DELETED_KEY, "1")
    } catch {
        // Stockage indisponible (navigation privée stricte…) : la suppression reste effective, sans message
    }
}

/** Vrai si un compte vient d'être supprimé dans cet onglet ; le signal est effacé (affiché une seule fois). */
export function consumeAccountDeletedNotice(): boolean {
    try {
        const deleted = window.sessionStorage.getItem(ACCOUNT_DELETED_KEY) === "1"
        window.sessionStorage.removeItem(ACCOUNT_DELETED_KEY)
        return deleted
    } catch {
        return false
    }
}
