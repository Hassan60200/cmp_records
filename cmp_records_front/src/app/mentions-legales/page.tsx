import type { Metadata } from "next"
import Link from "next/link"
import { LegalDraftNotice, LegalPage, type LegalSection } from "@/components/legal/legal-page"
import { LegalMark } from "@/components/legal/legal-mark"

const LAST_UPDATED = "2026-12-07"

// Pas d'indexation tant que la page contient des informations à compléter (éditeur, hébergeurs…) :
// un moteur de recherche ne doit pas mémoriser une version incomplète. À passer en index: true une fois
// tous les « À COMPLÉTER » remplis et le texte validé.
export const metadata: Metadata = {
    title: "Mentions légales",
    description:
        "Mentions légales du site CMP Records : éditeur, directeur de la publication, hébergeurs et propriété intellectuelle.",
    robots: { index: false, follow: true },
}

const sections: LegalSection[] = [
    {
        id: "editeur",
        title: "Éditeur du site",
        content: (
            <>
                <p>
                    Le site <LegalMark text="[À COMPLÉTER : adresse (nom de domaine) du site en production]" /> est
                    édité sous le nom commercial « CMP Records » par :
                </p>
                <ul>
                    <li>
                        <strong>Nom ou raison sociale :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : nom et prénom de l'éditeur (personne physique) ou raison sociale (société)]" />
                    </li>
                    <li>
                        <strong>Forme juridique et capital social :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : forme juridique et montant du capital social, si l'éditeur est une société]" />
                    </li>
                    <li>
                        <strong>Adresse :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : adresse du siège social ou de l'établissement]" />
                    </li>
                    <li>
                        <strong>Téléphone :</strong> <LegalMark text="[À COMPLÉTER : numéro de téléphone de l'éditeur]" />
                    </li>
                    <li>
                        <strong>Adresse e-mail :</strong> contact@cmprecords.fr{" "}
                        <LegalMark text="[À VALIDER : adresse e-mail affichée sur le site, à confirmer comme adresse de contact de l'éditeur]" />
                    </li>
                    <li>
                        <strong>Immatriculation :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : numéro SIRET et immatriculation (RCS ou RM avec la ville), si l'éditeur est un professionnel]" />
                    </li>
                    <li>
                        <strong>Numéro de TVA intracommunautaire :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : numéro de TVA intracommunautaire, le cas échéant]" />
                    </li>
                </ul>
            </>
        ),
    },
    {
        id: "directeur-publication",
        title: "Directeur de la publication",
        content: (
            <p>
                Le directeur de la publication est{" "}
                <LegalMark text="[À COMPLÉTER : nom, prénom et qualité du directeur de la publication]" />.
            </p>
        ),
    },
    {
        id: "hebergement",
        title: "Hébergement",
        content: (
            <>
                <h3>Site internet</h3>
                <p>
                    Le site (pages consultées dans le navigateur) est hébergé par Vercel :{" "}
                    <LegalMark text="[À COMPLÉTER : raison sociale, adresse et numéro de téléphone de l'hébergeur du site (Vercel), à reprendre des informations légales publiées par Vercel]" />
                </p>
                <h3>Application de réservation et données</h3>
                <p>
                    L&apos;interface de programmation (API) qui gère les comptes, les réservations et les messages, ainsi
                    que la base de données, est hébergée par :{" "}
                    <LegalMark text="[À COMPLÉTER : raison sociale, adresse et numéro de téléphone de l'hébergeur de l'API et de la base de données]" />
                </p>
            </>
        ),
    },
    {
        id: "propriete-intellectuelle",
        title: "Propriété intellectuelle",
        content: (
            <>
                <p>
                    L&apos;ensemble des éléments du site (textes, logo, nom « CMP Records », visuels, mise en page) est
                    protégé par le droit de la propriété intellectuelle. Toute reproduction, représentation ou adaptation,
                    totale ou partielle, sans l&apos;autorisation écrite préalable de l&apos;éditeur est interdite.
                </p>
                <p>
                    <LegalMark text="[À VALIDER : titularité des droits sur le logo, le nom « CMP Records » (dépôt de marque éventuel), les visuels et les contenus audio ou vidéo du site (créations propres ou sous licence)]" />
                </p>
                <p>
                    Les marques et logos de services tiers cités sur le site (par exemple Instagram ou YouTube) restent la
                    propriété de leurs titulaires.
                </p>
            </>
        ),
    },
    {
        id: "donnees-personnelles",
        title: "Données personnelles et cookies",
        content: (
            <p>
                Le traitement de vos données personnelles et l&apos;usage des cookies sont décrits dans la{" "}
                <Link href="/confidentialite">politique de confidentialité</Link>.
            </p>
        ),
    },
    {
        id: "contact",
        title: "Contact",
        content: (
            <p>
                Pour toute question sur le site ou pour signaler un contenu, vous pouvez écrire à l&apos;éditeur à
                l&apos;adresse indiquée ci-dessus ou depuis la <Link href="/contact">page contact</Link>.
            </p>
        ),
    },
]

export default function LegalNoticePage() {
    return (
        <LegalPage
            title="Mentions légales"
            lastUpdated={LAST_UPDATED}
            notices={[<LegalDraftNotice key="draft" />]}
            sections={sections}
        />
    )
}
