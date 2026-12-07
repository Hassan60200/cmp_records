/** Fait télécharger un contenu texte généré côté client (Blob + lien temporaire). */
export function downloadTextFile(content: string, fileName: string, mimeType: string): void {
    const url = URL.createObjectURL(new Blob([content], { type: mimeType }))
    const link = document.createElement("a")
    link.href = url
    link.download = fileName
    document.body.appendChild(link)
    link.click()
    link.remove()
    // Laisse au navigateur le temps de démarrer le téléchargement avant de libérer l'URL
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}
