import type { Metadata } from "next"
import Link from "next/link"
import { LegalDraftNotice, LegalPage, type LegalSection } from "@/components/legal/legal-page"
import { LegalMark } from "@/components/legal/legal-mark"

const LAST_UPDATED = "2026-12-07"

// Structure prête pour le paiement en ligne, pas encore applicable : pas d'indexation tant que les
// « À COMPLÉTER » (prix, acompte, médiateur…) et les « À VALIDER » ne sont pas levés.
export const metadata: Metadata = {
    title: "Conditions générales de vente",
    description:
        "Conditions générales de vente des prestations du studio CMP Records : services, prix, réservation, acompte, annulation, rétractation et litiges.",
    robots: { index: false, follow: true },
}

// Règles reprises du code : grille de 30 min et horaires (BookableSlotPolicy), annulation client jusqu'à 48 h
// avant la séance (Booking::CUSTOMER_CANCELLATION_NOTICE_HOURS), annulation par le studio avec e-mail
// (CancelBookingByAdminHandler), statut « en attente » réservé au futur acompte (BookingStatus::PENDING).
const sections: LegalSection[] = [
    {
        id: "objet",
        title: "Objet et champ d'application",
        content: (
            <>
                <p>
                    Les présentes conditions générales de vente (CGV) s&apos;appliquent aux prestations de studio réservées
                    sur ce site auprès de{" "}
                    <LegalMark text="[À COMPLÉTER : nom ou raison sociale du prestataire (voir les mentions légales)]" />,
                    exerçant sous le nom commercial « CMP Records » (ci-après « le studio »), par toute personne disposant
                    d&apos;un compte client (ci-après « le client »).
                </p>
                <p>
                    Toute réservation implique l&apos;acceptation des CGV en vigueur au jour de la réservation.{" "}
                    <LegalMark text="[À VALIDER : modalités d'acceptation des CGV lors de la réservation (case à cocher) et application aux clients professionnels]" />
                </p>
            </>
        ),
    },
    {
        id: "prestataire",
        title: "Identification du studio",
        content: (
            <p>
                Les informations relatives au studio (identité, adresse, immatriculation, contact) figurent dans les{" "}
                <Link href="/mentions-legales">mentions légales</Link>.
            </p>
        ),
    },
    {
        id: "services-prix",
        title: "Services et prix",
        content: (
            <>
                <p>Le studio propose à la réservation les services suivants :</p>
                <ul>
                    <li>
                        <strong>Enregistrement</strong> : session d&apos;enregistrement en studio ;
                    </li>
                    <li>
                        <strong>Mixage &amp; Mastering</strong> : mixage et mastering de vos pistes audio ;
                    </li>
                    <li>
                        <strong>Production</strong> : création d&apos;instrumentales et production complète.
                    </li>
                </ul>
                <p>
                    Prix : <LegalMark text="[À COMPLÉTER : grille tarifaire (prix TTC par service et par durée de séance)]" />
                </p>
                <p>
                    TVA : <LegalMark text="[À COMPLÉTER : régime de TVA applicable (taux appliqué, ou mention « TVA non applicable, art. 293 B du CGI » le cas échéant)]" />
                </p>
                <p>
                    Le prix applicable est celui affiché au moment de la réservation.{" "}
                    <LegalMark text="[À VALIDER : affichage du prix total avant validation de la réservation]" />
                </p>
            </>
        ),
    },
    {
        id: "reservation",
        title: "Réservation",
        content: (
            <>
                <p>La réservation se fait en ligne, depuis un compte client, dans le calendrier du studio :</p>
                <ul>
                    <li>
                        les créneaux commencent et se terminent à l&apos;heure pile ou à la demie (pas de 30 minutes), le
                        même jour ;
                    </li>
                    <li>
                        ils doivent se situer pendant les horaires d&apos;ouverture affichés dans le calendrier, en dehors
                        des jours de fermeture du studio ;
                    </li>
                    <li>un créneau déjà réservé par un autre client ne peut pas être choisi.</li>
                </ul>
                <p>
                    Une fois le paiement en ligne en place, le créneau choisi est retenu « en attente » jusqu&apos;au
                    paiement de l&apos;acompte, puis la réservation est confirmée. Un e-mail de confirmation est envoyé au
                    client, puis un e-mail de rappel la veille de la séance.
                </p>
                <p>
                    <LegalMark text="[À VALIDER : moment de formation du contrat (validation de la réservation ou paiement de l'acompte)]" />
                </p>
            </>
        ),
    },
    {
        id: "acompte",
        title: "Acompte et paiement",
        content: (
            <ul>
                <li>
                    Montant de l&apos;acompte :{" "}
                    <LegalMark text="[À COMPLÉTER : montant ou pourcentage de l'acompte demandé à la réservation]" />
                </li>
                <li>
                    Délai de paiement :{" "}
                    <LegalMark text="[À COMPLÉTER : délai pour payer l'acompte avant que le créneau retenu ne soit libéré]" />
                </li>
                <li>
                    Paiement en ligne :{" "}
                    <LegalMark text="[À VALIDER : prestataire de paiement (Stripe prévu) et moyens de paiement acceptés]" />
                </li>
                <li>
                    Solde : <LegalMark text="[À COMPLÉTER : date et moyens de paiement du solde de la prestation]" />
                </li>
                <li>
                    <LegalMark text="[À VALIDER : qualification juridique de la somme versée (acompte ou arrhes) et conséquences en cas d'annulation]" />
                </li>
            </ul>
        ),
    },
    {
        id: "annulation",
        title: "Annulation et modification",
        content: (
            <>
                <h3>Annulation par le client</h3>
                <p>
                    Le client peut annuler sa réservation depuis son espace « Mon compte » jusqu&apos;à 48 heures avant le
                    début de la séance. Il reçoit alors un e-mail de confirmation d&apos;annulation et le créneau redevient
                    disponible. À moins de 48 heures du début de la séance, l&apos;annulation en ligne n&apos;est plus
                    possible.
                </p>
                <ul>
                    <li>
                        Annulation 48 heures ou plus avant la séance :{" "}
                        <LegalMark text="[À VALIDER : remboursement de l'acompte en cas d'annulation dans le délai]" />
                    </li>
                    <li>
                        Annulation à moins de 48 heures, retard ou absence :{" "}
                        <LegalMark text="[À COMPLÉTER : conséquences d'une annulation tardive, d'un retard ou d'une absence (sort de l'acompte, prestation due)]" />
                    </li>
                </ul>

                <h3>Annulation par le studio</h3>
                <p>
                    Le studio peut être amené à annuler une réservation, notamment en cas de fermeture exceptionnelle. Le
                    client en est informé par e-mail si la séance n&apos;a pas commencé.{" "}
                    <LegalMark text="[À VALIDER : remboursement intégral de l'acompte et éventuelle proposition d'un nouveau créneau en cas d'annulation par le studio]" />
                </p>

                <h3>Modification</h3>
                <p>
                    <LegalMark text="[À COMPLÉTER : possibilité et modalités de modification d'une réservation (le site ne permet aujourd'hui que l'annulation puis une nouvelle réservation)]" />
                </p>
            </>
        ),
    },
    {
        id: "retractation",
        title: "Droit de rétractation",
        content: (
            <p>
                <LegalMark text="[À VALIDER : application aux séances de studio, prestations datées, de l'exception au droit de rétractation de l'article L221-28 12° du Code de la consommation ; à défaut, délai de rétractation de 14 jours, ses modalités et le formulaire type de rétractation]" />
            </p>
        ),
    },
    {
        id: "deroulement",
        title: "Déroulement des séances et enregistrements",
        content: (
            <p>
                <LegalMark text="[À COMPLÉTER : règles d'accès et d'utilisation du studio (accompagnants, matériel), remise et durée de conservation des fichiers enregistrés, droits sur les enregistrements et productions]" />
            </p>
        ),
    },
    {
        id: "responsabilite",
        title: "Responsabilité",
        content: (
            <p>
                <LegalMark text="[À VALIDER : responsabilité du studio et du client (dommages au matériel, perte de fichiers, contenus enregistrés par le client, force majeure)]" />
            </p>
        ),
    },
    {
        id: "donnees-personnelles",
        title: "Données personnelles",
        content: (
            <p>
                Les données collectées lors de la réservation sont traitées conformément à la{" "}
                <Link href="/confidentialite">politique de confidentialité</Link>.
            </p>
        ),
    },
    {
        id: "litiges",
        title: "Droit applicable, litiges et médiation",
        content: (
            <>
                <p>
                    Droit applicable : <LegalMark text="[À VALIDER : droit applicable aux CGV (droit français)]" />
                </p>
                <p>
                    En cas de difficulté, le client est invité à contacter d&apos;abord le studio depuis la{" "}
                    <Link href="/contact">page contact</Link> afin de rechercher une solution amiable.
                </p>
                <p>
                    Médiation de la consommation : le client consommateur peut recourir gratuitement au médiateur de la
                    consommation suivant :{" "}
                    <LegalMark text="[À COMPLÉTER : nom, adresse et site internet du médiateur de la consommation auquel le studio a adhéré]" />
                </p>
                <p>
                    Juridiction compétente :{" "}
                    <LegalMark text="[À VALIDER : règles de compétence des tribunaux en l'absence de solution amiable]" />
                </p>
            </>
        ),
    },
]

export default function TermsOfSalePage() {
    return (
        <LegalPage
            title="Conditions générales de vente"
            lastUpdated={LAST_UPDATED}
            notices={[
                <p key="applicable">
                    <strong className="font-semibold text-yellow-400">
                        Applicable à partir de la mise en place du paiement en ligne.
                    </strong>{" "}
                    Le paiement en ligne n&apos;est pas encore disponible sur le site.{" "}
                    <LegalMark text="[À VALIDER : conditions applicables aux réservations effectuées avant la mise en place du paiement en ligne]" />
                </p>,
                <LegalDraftNotice key="draft" />,
            ]}
            sections={sections}
        />
    )
}
