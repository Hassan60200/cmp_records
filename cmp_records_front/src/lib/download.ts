/** Fait télécharger un contenu binaire ou texte (Blob) via un lien temporaire. */
export function downloadBlob(blob: Blob, fileName: string): void {
    const url = URL.createObjectURL(blob)
    const link = document.createElement("a")
    link.href = url
    link.download = fileName
    document.body.appendChild(link)
    link.click()
    link.remove()
    // Laisse au navigateur le temps de démarrer le téléchargement avant de libérer l'URL
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

/** Fait télécharger un contenu texte généré côté client (Blob + lien temporaire). */
export function downloadTextFile(content: string, fileName: string, mimeType: string): void {
    downloadBlob(new Blob([content], { type: mimeType }), fileName)
}
