import type { Metadata } from "next"
import Link from "next/link"
import { LegalDraftNotice, LegalPage, type LegalSection } from "@/components/legal/legal-page"
import { LegalMark } from "@/components/legal/legal-mark"

const LAST_UPDATED = "2026-12-09"

// Paiement en ligne de l'acompte en place (Stripe Checkout) : pas d'indexation tant que les
// « À COMPLÉTER » (prix, solde, médiateur…) et les « À VALIDER » ne sont pas levés.
// Pourcentage et délai repris des valeurs par défaut du back : BOOKING_DEPOSIT_PERCENT (30) et
// BOOKING_PAYMENT_TIMEOUT_MINUTES (30) ; à corriger ici si la configuration de production diffère.
export const metadata: Metadata = {
    title: "Conditions générales de vente",
    description:
        "Conditions générales de vente des prestations du studio CMP Records : services, prix, réservation, acompte, annulation, rétractation et litiges.",
    robots: { index: false, follow: true },
}

// Règles reprises du code : grille de 30 min et horaires (BookableSlotPolicy), annulation client jusqu'à 48 h
// avant la séance (Booking::CUSTOMER_CANCELLATION_NOTICE_HOURS), annulation par le studio avec e-mail
// (CancelBookingByAdminHandler), réservation « en attente » jusqu'au paiement de l'acompte (BookingStatus::PENDING),
// acompte (DepositPolicy : pourcentage du prix figé, arrondi au centime, aucun en dessous de 0,50 €), remboursement
// selon l'auteur et le délai (DepositRefundPolicy), réservation enregistrée par le studio (Booking::recordByStudio).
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
                <p>
                    Les services proposés (par exemple enregistrement, mixage et mastering, production), leur description,
                    leur prix horaire TTC et leur durée minimale de séance sont affichés sur la{" "}
                    <Link href="/booking">page de réservation</Link>.
                </p>
                <p>
                    Prix : <LegalMark text="[À COMPLÉTER : grille tarifaire (prix TTC par service et par durée de séance)]" />
                </p>
                <p>
                    Le prix d&apos;une séance est égal au prix horaire du service multiplié par la durée de la séance,
                    arrondi au centime. Il est affiché à titre d&apos;estimation avant la réservation, puis{" "}
                    <strong>figé au moment de la réservation</strong> : un changement de tarif ultérieur ne modifie pas
                    une réservation déjà faite. Lorsqu&apos;un service est indiqué « Tarif à définir », le prix de la
                    séance est communiqué par le studio et aucun acompte n&apos;est demandé en ligne.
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
                    Lorsqu&apos;un acompte est demandé (voir l&apos;article suivant), le client accepte les présentes CGV
                    puis est redirigé vers la page de paiement. Le créneau est retenu « en attente » jusqu&apos;au
                    paiement de l&apos;acompte, et la réservation est confirmée dès que le paiement est reçu. Sans
                    acompte (service sans tarif affiché, ou acompte inférieur à 0,50 €), la réservation est confirmée
                    immédiatement. Dans les deux cas, un e-mail de confirmation est envoyé au client, puis un e-mail de
                    rappel la veille de la séance.
                </p>
                <p>
                    Le studio peut aussi enregistrer une réservation pour le compte du client, par exemple à la suite
                    d&apos;un appel téléphonique. Elle est alors confirmée immédiatement, sans paiement en ligne :
                    l&apos;acompte éventuel est à régler au studio, et le client reçoit le même e-mail de confirmation.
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
                    <strong>Montant :</strong> pour un service dont le prix est affiché, un acompte de 30 % du prix de la
                    séance, arrondi au centime, est payé à la réservation. Son montant et le reste à payer au studio sont
                    indiqués avant le paiement. Aucun acompte n&apos;est demandé lorsque le service est sans tarif affiché
                    ou que l&apos;acompte serait inférieur à 0,50 €.
                </li>
                <li>
                    <strong>Paiement en ligne :</strong> par carte bancaire, sur une page de paiement sécurisée hébergée
                    par Stripe. Les données de carte sont saisies chez Stripe et ne sont jamais communiquées au studio.
                </li>
                <li>
                    <strong>Délai de paiement :</strong> l&apos;acompte doit être payé dans les 30 minutes qui suivent la
                    réservation. Pendant ce délai, le client peut reprendre le paiement depuis son espace « Mon compte ».
                    Passé ce délai, la réservation est annulée, le créneau est libéré et le client en est informé par
                    e-mail ; un paiement qui parviendrait malgré tout après l&apos;annulation est intégralement remboursé.
                </li>
                <li>
                    <strong>Réservation enregistrée par le studio :</strong> l&apos;acompte éventuel, calculé de la même
                    façon, est à régler au studio.
                </li>
                <li>
                    <strong>Solde :</strong> le reste du prix de la séance est à régler au studio.{" "}
                    <LegalMark text="[À COMPLÉTER : date et moyens de paiement du solde de la prestation]" />
                </li>
                <li>
                    <LegalMark text="[À VALIDER : qualification juridique de la somme versée (acompte ou arrhes) au regard des règles de remboursement ci-dessous, et mention à retenir dans tout le site]" />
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
                        <strong>Annulation 48 heures ou plus avant la séance :</strong> l&apos;acompte payé en ligne est
                        intégralement remboursé, sur la carte utilisée pour le paiement. Si l&apos;acompte n&apos;avait pas
                        encore été payé, la page de paiement est fermée et rien n&apos;est dû.
                    </li>
                    <li>
                        <strong>Moins de 48 heures avant la séance :</strong> l&apos;annulation en ligne n&apos;est plus
                        possible et l&apos;acompte reste acquis au studio. C&apos;est aussi le cas lorsque le client
                        supprime son compte : ses séances à venir sont annulées, l&apos;acompte étant remboursé si la
                        séance a lieu dans 48 heures ou plus, et conservé sinon.{" "}
                        <LegalMark text="[À VALIDER : conservation de l'acompte en cas d'annulation tardive ; conséquences d'un retard ou d'une absence (prestation due ou non)]" />
                    </li>
                </ul>

                <h3>Annulation par le studio</h3>
                <p>
                    Le studio peut être amené à annuler une réservation, notamment en cas de fermeture exceptionnelle. Le
                    client en est informé par e-mail si la séance n&apos;a pas commencé. L&apos;acompte payé en ligne est
                    alors <strong>toujours intégralement remboursé</strong>, quel que soit le délai.{" "}
                    <LegalMark text="[À VALIDER : éventuelle proposition d'un nouveau créneau en cas d'annulation par le studio]" />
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
                        Le paiement en ligne de l&apos;acompte est disponible sur le site.
                    </strong>{" "}
                    <LegalMark text="[À COMPLÉTER : date d'entrée en vigueur de ces CGV ; conditions applicables aux réservations effectuées avant cette date, sans acompte]" />
                </p>,
                <LegalDraftNotice key="draft" />,
            ]}
            sections={sections}
        />
    )
}
