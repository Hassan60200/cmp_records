import type { Metadata } from "next"
import Link from "next/link"
import { LegalDraftNotice, LegalPage, type LegalSection } from "@/components/legal/legal-page"
import { LegalMark } from "@/components/legal/legal-mark"

const LAST_UPDATED = "2026-12-09"

// Pas d'indexation tant que la page contient des informations à compléter (responsable du traitement,
// durées, sous-traitants…). À passer en index: true une fois le texte complété et validé.
export const metadata: Metadata = {
    title: "Politique de confidentialité",
    description:
        "Données personnelles traitées par CMP Records (compte, réservations, messages de contact), finalités, durées de conservation, destinataires, cookies et droits.",
    robots: { index: false, follow: true },
}

// Contenu établi à partir du code (cmp_records_back : mappings Doctrine des tables users, booking et
// contact_message, rate_limiter.yaml, monolog.yaml, lexik_jwt_authentication.yaml ; front : useAuth, apiFetch).
// À mettre à jour à chaque nouvelle donnée collectée ou nouveau prestataire.
const sections: LegalSection[] = [
    {
        id: "responsable",
        title: "Responsable du traitement",
        content: (
            <>
                <p>
                    Le responsable du traitement des données personnelles collectées sur ce site est{" "}
                    <LegalMark text="[À COMPLÉTER : identité du responsable du traitement (en principe l'éditeur indiqué dans les mentions légales) et adresse]" />
                    , joignable à l&apos;adresse contact@cmprecords.fr{" "}
                    <LegalMark text="[À VALIDER : adresse e-mail affichée sur le site, à confirmer pour les demandes relatives aux données personnelles]" />
                    .
                </p>
                <p>
                    Délégué à la protection des données :{" "}
                    <LegalMark text="[À COMPLÉTER : coordonnées du délégué à la protection des données (DPO) s'il en a été désigné un, sinon supprimer cette mention]" />
                </p>
            </>
        ),
    },
    {
        id: "donnees-collectees",
        title: "Données collectées",
        content: (
            <>
                <h3>Compte client</h3>
                <p>Lors de l&apos;inscription, puis dans votre espace « Mon compte » :</p>
                <ul>
                    <li>prénom, nom, adresse e-mail et numéro de téléphone ;</li>
                    <li>
                        mot de passe, conservé uniquement sous forme d&apos;empreinte (hachage) : il n&apos;est jamais
                        enregistré en clair ;
                    </li>
                    <li>
                        rôle du compte (client ou administrateur), date de création du compte et, le cas échéant, date de
                        suppression du compte ;
                    </li>
                    <li>
                        en cas de demande de réinitialisation du mot de passe : empreinte du lien de réinitialisation et
                        sa date d&apos;expiration (une heure), effacées dès que le mot de passe est changé.
                    </li>
                </ul>

                <h3>Compte créé par le studio</h3>
                <p>
                    Le studio peut aussi créer votre compte lui-même, par exemple lorsque vous réservez une séance par
                    téléphone ou sur place. Dans ce cas, les données ne sont pas saisies par vous mais communiquées au
                    studio, qui les enregistre :
                </p>
                <ul>
                    <li>prénom, nom, adresse e-mail et numéro de téléphone ;</li>
                    <li>
                        l&apos;indication que le compte a été créé par le studio, et sa date de création ;
                    </li>
                    <li>
                        aucun mot de passe : vous recevez un e-mail d&apos;invitation « Votre compte a été créé » qui
                        contient un lien pour choisir le vôtre. Seule l&apos;empreinte de ce lien est conservée, avec sa
                        date d&apos;expiration (7 jours) ; elle est effacée dès que vous avez choisi votre mot de passe.
                        Tant que ce n&apos;est pas fait, personne ne peut se connecter au compte. Le studio peut vous
                        renvoyer une invitation, ce qui rend la précédente inutilisable.
                    </li>
                </ul>
                <p>
                    <LegalMark text="[À VALIDER : information des personnes dont les données ne sont pas collectées directement auprès d'elles (article 14 du RGPD) : l'e-mail d'invitation, qui renvoie à cette page, suffit-il ?]" />
                </p>

                <h3>Réservations</h3>
                <ul>
                    <li>numéro de réservation et compte client associé ;</li>
                    <li>service réservé (Enregistrement, Mixage &amp; Mastering ou Production) ;</li>
                    <li>date et heures de début et de fin de la séance, durée ;</li>
                    <li>
                        statut (en attente d&apos;acompte, confirmée ou annulée) ;
                    </li>
                    <li>
                        dates de création, de modification et, le cas échéant, d&apos;annulation et d&apos;envoi du rappel
                        de la veille ;
                    </li>
                    <li>
                        origine de la réservation : faite par vous sur le site, ou enregistrée par le studio (par exemple
                        après un appel téléphonique), auquel cas l&apos;acompte éventuel est à régler au studio ;
                    </li>
                    <li>
                        le cas échéant, une <strong>note interne</strong> du studio sur la séance (1 000 caractères au
                        plus), par exemple le matériel à prévoir ou le nombre de musiciens. Elle sert uniquement à
                        l&apos;organisation du studio : elle n&apos;est visible que par l&apos;équipe du studio, et ne
                        figure ni dans votre espace client, ni dans les e-mails, ni dans le fichier téléchargeable de vos
                        données. Vous pouvez en obtenir la communication en écrivant au studio (voir « Vos droits »).
                    </li>
                </ul>
                <p>
                    <LegalMark text="[À VALIDER : règles de rédaction des notes internes (faits utiles à la séance seulement, aucune donnée sensible ni appréciation sur la personne) et leur exclusion de l'export en libre-service, la communication restant possible sur demande (droit d'accès, article 15 du RGPD)]" />
                </p>
                <h3>Paiement de l&apos;acompte</h3>
                <p>
                    Pour un service dont le tarif est fixé, un acompte est payé en ligne sur une page de paiement hébergée
                    par Stripe. Vos données bancaires (numéro de carte, date d&apos;expiration, cryptogramme) sont saisies
                    sur cette page et traitées par Stripe : <strong>elles ne transitent jamais par CMP Records</strong>, qui
                    ne les reçoit ni ne les conserve. Le studio enregistre seulement, pour chaque acompte :
                </p>
                <ul>
                    <li>la réservation concernée, le montant et la devise ;</li>
                    <li>
                        le statut du paiement (en attente, payé, remboursé ou expiré) et ses dates (création, échéance,
                        paiement, remboursement, expiration) ;
                    </li>
                    <li>
                        les identifiants techniques attribués par Stripe (session de paiement, paiement, remboursement) et
                        l&apos;adresse de la page de paiement, pour pouvoir la reprendre tant qu&apos;elle est valable.
                    </li>
                </ul>
                <p>
                    Le studio transmet à Stripe le montant de l&apos;acompte, un libellé (pourcentage, service et numéro de
                    réservation) et des identifiants techniques de la réservation et du paiement ; ni votre nom, ni votre
                    adresse e-mail, ni votre téléphone ne lui sont envoyés par le studio. Les données que vous saisissez
                    sur la page de paiement (dont votre adresse e-mail) sont recueillies directement par Stripe.
                </p>

                <h3>Messages envoyés par le formulaire de contact</h3>
                <ul>
                    <li>nom, adresse e-mail, numéro de téléphone (facultatif) ;</li>
                    <li>sujet et contenu du message, date d&apos;envoi et indication « lu / non lu » pour le studio.</li>
                </ul>

                <h3>Données techniques</h3>
                <ul>
                    <li>
                        <strong>Connexion :</strong> un cookie d&apos;authentification contenant un jeton signé (adresse
                        e-mail et rôle du compte, dates d&apos;émission et d&apos;expiration) et, dans le stockage local de
                        votre navigateur, l&apos;identifiant numérique de votre compte (voir « Cookies et stockage local »).
                    </li>
                    <li>
                        <strong>Protection contre les abus :</strong> votre adresse IP (et, pour la connexion et le mot de
                        passe oublié, l&apos;adresse e-mail saisie) sert à compter les tentatives de connexion,
                        d&apos;inscription, de réinitialisation du mot de passe, de réservation et d&apos;envoi de messages ;
                        les tentatives de changement de mot de passe et de suppression du compte sont comptées par
                        compte. Ces compteurs sont temporaires (de 5 minutes à 1 heure selon l&apos;action).
                    </li>
                    <li>
                        <strong>Journaux de l&apos;application :</strong> erreurs techniques (par exemple l&apos;échec
                        d&apos;envoi d&apos;un e-mail, avec le numéro de la réservation ou du compte concerné) et requêtes
                        refusées pour des raisons de sécurité (méthode, adresse de la page et site d&apos;origine).
                    </li>
                    <li>
                        <strong>Journaux des hébergeurs :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : données enregistrées par les hébergeurs du site et de l'API dans leurs journaux d'accès (adresse IP, date, page demandée, navigateur…) et durée de conservation]" />
                    </li>
                </ul>
            </>
        ),
    },
    {
        id: "finalites",
        title: "Finalités et bases légales",
        content: (
            <>
                <ul>
                    <li>
                        <strong>Création et gestion de votre compte, réservation et annulation des séances</strong>{" "}
                        (affichage de vos réservations, contrôle des créneaux disponibles) : exécution du contrat ou de
                        mesures précontractuelles prises à votre demande.{" "}
                        <LegalMark text="[À VALIDER : base légale « exécution du contrat » (article 6.1.b du RGPD)]" />
                    </li>
                    <li>
                        <strong>Création de votre compte par le studio</strong> (réservation par téléphone ou sur place)
                        et envoi de l&apos;invitation à choisir votre mot de passe : mesures précontractuelles prises à
                        votre demande, ou exécution du contrat.{" "}
                        <LegalMark text="[À VALIDER : base légale de la création d'un compte par le studio pour le compte d'un client]" />
                    </li>
                    <li>
                        <strong>E-mails liés à votre compte et à vos réservations</strong> (bienvenue, invitation à
                        choisir votre mot de passe, confirmation, rappel la veille de la séance, annulation,
                        réinitialisation du mot de passe) : exécution du contrat.{" "}
                        <LegalMark text="[À VALIDER : base légale des e-mails de service, notamment de l'e-mail de bienvenue (exécution du contrat ou intérêt légitime)]" />
                    </li>
                    <li>
                        <strong>Réponse à vos messages de contact</strong> : intérêt légitime du studio à répondre aux
                        demandes qui lui sont adressées, ou mesures précontractuelles si votre demande porte sur une
                        prestation.{" "}
                        <LegalMark text="[À VALIDER : base légale du traitement des messages de contact]" />
                    </li>
                    <li>
                        <strong>Sécurité du site</strong> (limitation des tentatives, journaux techniques, vérification de
                        l&apos;origine des requêtes) : intérêt légitime à protéger le service et les comptes.{" "}
                        <LegalMark text="[À VALIDER : base légale « intérêt légitime » pour la sécurité]" />
                    </li>
                    <li>
                        <strong>Statistiques internes</strong> (nombre de réservations par mois et par service, créneaux
                        les plus demandés), calculées à partir des réservations pour l&apos;organisation du studio, sans
                        outil de mesure d&apos;audience : intérêt légitime.{" "}
                        <LegalMark text="[À VALIDER : base légale des statistiques internes]" />
                    </li>
                    <li>
                        <strong>Paiement en ligne de l&apos;acompte</strong> (encaissement, confirmation de la
                        réservation au paiement, remboursement en cas d&apos;annulation) : exécution du contrat, et respect
                        des obligations comptables pour la conservation des pièces.{" "}
                        <LegalMark text="[À VALIDER : bases légales du paiement de l'acompte et des remboursements]" />
                    </li>
                </ul>
                <p>
                    Vos données ne sont ni vendues, ni utilisées à des fins de prospection commerciale, ni utilisées pour
                    une prise de décision automatisée.
                </p>
            </>
        ),
    },
    {
        id: "conservation",
        title: "Durées de conservation",
        content: (
            <>
                <ul>
                    <li>
                        <strong>Compte client :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation des comptes — proposition à valider : tant que le compte est utilisé, puis 3 ans après la dernière activité ou dès la demande de suppression]" />
                    </li>
                    <li>
                        <strong>Réservations :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation des réservations, y compris annulées — proposition à valider : 3 ans après la date de la séance, ou 10 ans pour celles donnant lieu à une pièce comptable (acompte payé)]" />
                    </li>
                    <li>
                        <strong>Paiements d&apos;acompte :</strong> conservés avec la réservation à laquelle ils se
                        rattachent.{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation des paiements d'acompte (pièces comptables) — proposition à valider : 10 ans à compter de la clôture de l'exercice]" />
                    </li>
                    <li>
                        <strong>Note interne d&apos;une réservation :</strong> modifiable ou effaçable à tout moment par le
                        studio, et conservée au plus aussi longtemps que la réservation.{" "}
                        <LegalMark text="[À VALIDER : durée de conservation des notes internes — proposition : les effacer dès que la séance a eu lieu et n'appelle plus de suivi]" />
                    </li>
                    <li>
                        <strong>Messages de contact :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation des messages de contact — proposition à valider : 1 an après le dernier échange]" />
                    </li>
                    <li>
                        <strong>Lien de réinitialisation du mot de passe :</strong> une heure au plus, effacé dès son
                        utilisation.
                    </li>
                    <li>
                        <strong>Lien d&apos;invitation (compte créé par le studio) :</strong> 7 jours au plus, effacé dès
                        son utilisation ou remplacé par une nouvelle invitation.{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation d'un compte créé par le studio dont l'invitation n'a jamais été utilisée — proposition à valider : suppression au bout de 3 mois]" />
                    </li>
                    <li>
                        <strong>Cookie d&apos;authentification :</strong> une heure, ou jusqu&apos;à la déconnexion.
                    </li>
                    <li>
                        <strong>Compteurs de tentatives (adresse IP, adresse e-mail saisie ou compte) :</strong> de 5 minutes à 1 heure selon l&apos;action.
                    </li>
                    <li>
                        <strong>Journaux techniques :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : durée de conservation des journaux de l'application et des hébergeurs — proposition à valider : 6 mois à 1 an]" />
                    </li>
                </ul>
                <p>
                    <LegalMark text="[À VALIDER : la suppression automatique des données à l'issue de ces durées n'est pas encore en place dans l'application ; à mettre en œuvre ou à effectuer manuellement]" />
                </p>
            </>
        ),
    },
    {
        id: "destinataires",
        title: "Destinataires et sous-traitants",
        content: (
            <>
                <p>
                    Vos données sont accessibles uniquement aux personnes habilitées du studio (comptes administrateurs),
                    pour la gestion des réservations, des comptes et des messages.
                </p>
                <p>Elles sont également traitées, pour le compte du studio, par les prestataires techniques suivants :</p>
                <ul>
                    <li>
                        <strong>Hébergement du site :</strong> Vercel.{" "}
                        <LegalMark text="[À COMPLÉTER : identité complète de l'hébergeur du site et référence de l'accord de traitement des données (DPA) conclu avec lui]" />
                    </li>
                    <li>
                        <strong>Hébergement de l&apos;API et de la base de données :</strong>{" "}
                        <LegalMark text="[À COMPLÉTER : nom de l'hébergeur de l'API et de la base de données et localisation des serveurs]" />
                    </li>
                    <li>
                        <strong>Envoi des e-mails</strong> (confirmations, rappels, réinitialisation du mot de passe,
                        transmission des messages de contact au studio) :{" "}
                        <LegalMark text="[À COMPLÉTER : prestataire d'envoi des e-mails utilisé en production]" />
                    </li>
                    <li>
                        <strong>Paiement en ligne de l&apos;acompte :</strong> Stripe (Stripe Payments Europe, Limited,
                        Irlande), qui héberge la page de paiement, traite les données de carte et effectue les
                        remboursements. Ses propres conditions s&apos;appliquent aux données que vous lui communiquez :{" "}
                        <a href="https://stripe.com/fr/privacy" rel="noopener noreferrer">
                            politique de confidentialité de Stripe
                        </a>
                        .{" "}
                        <LegalMark text="[À VALIDER : qualité de Stripe (sous-traitant ou responsable de traitement distinct pour les données de paiement) et référence de l'accord de traitement des données (DPA) accepté avec le compte Stripe]" />
                    </li>
                </ul>
            </>
        ),
    },
    {
        id: "transferts",
        title: "Transferts hors de l'Union européenne",
        content: (
            <p>
                <LegalMark text="[À VALIDER : existence de transferts de données hors de l'Union européenne par les prestataires ci-dessus (Vercel, prestataire d'e-mails, Stripe) et garanties applicables (décision d'adéquation, Data Privacy Framework, clauses contractuelles types)]" />
            </p>
        ),
    },
    {
        id: "securite",
        title: "Sécurité",
        content: (
            <ul>
                <li>
                    les mots de passe et les liens de réinitialisation et d&apos;invitation ne sont conservés que sous forme
                    d&apos;empreinte ;
                </li>
                <li>
                    le cookie d&apos;authentification est inaccessible aux scripts de la page (HttpOnly) et n&apos;est
                    transmis que sur une connexion chiffrée (Secure) ;
                </li>
                <li>le nombre de tentatives de connexion, d&apos;inscription et d&apos;envoi de formulaires est limité ;</li>
                <li>
                    les données de carte bancaire sont saisies sur la page de paiement de Stripe et ne transitent jamais
                    par le site ni par l&apos;API du studio ;
                </li>
                <li>chaque client n&apos;accède qu&apos;à son propre compte et à ses propres réservations.</li>
            </ul>
        ),
    },
    {
        id: "droits",
        title: "Vos droits",
        content: (
            <>
                <p>
                    Conformément au Règlement général sur la protection des données (RGPD) et à la loi « Informatique et
                    Libertés », vous disposez des droits suivants sur vos données :
                </p>
                <ul>
                    <li>droit d&apos;accès ;</li>
                    <li>droit de rectification ;</li>
                    <li>droit à l&apos;effacement ;</li>
                    <li>droit à la portabilité ;</li>
                    <li>droit d&apos;opposition ;</li>
                    <li>droit à la limitation du traitement ;</li>
                    <li>droit de définir des directives relatives au sort de vos données après votre décès.</li>
                </ul>
                <p>
                    Depuis votre espace client, vous pouvez vous-même :
                </p>
                <ul>
                    <li>
                        modifier vos prénom, nom et numéro de téléphone (
                        <Link href="/account/profile">Mon compte &gt; Profil</Link>) ;
                    </li>
                    <li>
                        télécharger une copie de vos données au format JSON : profil, réservations (y compris annulées)
                        et messages envoyés par le formulaire de contact avec l&apos;adresse e-mail de votre compte (
                        <Link href="/account/security">Mon compte &gt; Sécurité</Link>), ce qui répond à votre droit
                        d&apos;accès et à votre droit à la portabilité (les notes internes du studio n&apos;y figurent pas
                        et sont communiquées sur demande){" "}
                        <LegalMark text="[À VALIDER : export JSON en libre-service comme moyen d'exercer les droits d'accès et à la portabilité]" />{" "}
                        ;
                    </li>
                    <li>
                        supprimer votre compte (<Link href="/account/security">Mon compte &gt; Sécurité</Link>, mot de
                        passe demandé). Vos réservations à venir sont alors annulées (un e-mail d&apos;annulation vous est
                        envoyé pour chacune), les messages envoyés par le formulaire de contact avec l&apos;adresse e-mail
                        du compte sont supprimés, et le compte est anonymisé : prénom, nom, adresse e-mail et téléphone
                        sont effacés, et les réservations passées sont conservées sans donnée permettant de vous
                        identifier, pour l&apos;historique du studio. L&apos;adresse e-mail peut ensuite servir à créer un
                        nouveau compte. Un compte administrateur ne peut pas être supprimé de cette façon.{" "}
                        <LegalMark text="[À VALIDER : anonymisation et conservation des réservations passées comme mise en œuvre du droit à l'effacement]" />
                    </li>
                </ul>
                <p>
                    Pour toute autre demande (changement d&apos;adresse e-mail, opposition, limitation…), écrivez au
                    responsable du traitement à l&apos;adresse indiquée en section 1 ou utilisez la{" "}
                    <Link href="/contact">page contact</Link>. Une preuve d&apos;identité pourra vous être demandée en cas
                    de doute raisonnable. Une réponse vous sera apportée dans un délai d&apos;un mois, qui peut être
                    prolongé de deux mois en cas de demande complexe ; vous en serez alors informé.
                </p>
                <p>
                    Si votre compte a été créé par le studio et que vous n&apos;avez pas encore choisi votre mot de passe,
                    vous ne pouvez pas utiliser votre espace client : écrivez au studio de la même façon pour accéder à vos
                    données, les faire rectifier ou demander la suppression du compte.
                </p>
            </>
        ),
    },
    {
        id: "reclamation",
        title: "Réclamation auprès de la CNIL",
        content: (
            <p>
                Si vous estimez, après nous avoir contactés, que vos droits ne sont pas respectés, vous pouvez adresser une
                réclamation à la Commission nationale de l&apos;informatique et des libertés (CNIL), sur{" "}
                <a href="https://www.cnil.fr" rel="noopener noreferrer">
                    www.cnil.fr
                </a>
                .
            </p>
        ),
    },
    {
        id: "cookies",
        title: "Cookies et stockage local",
        content: (
            <>
                <p>Le site dépose uniquement les éléments suivants, nécessaires à son fonctionnement :</p>
                <ul>
                    <li>
                        <strong>Cookie « BEARER »</strong> : cookie d&apos;authentification déposé lors de la connexion,
                        valable une heure et supprimé à la déconnexion. Il permet de vous reconnaître sur les pages de votre
                        compte et lors d&apos;une réservation. Il est strictement nécessaire au service que vous demandez et
                        n&apos;exige donc pas votre consentement.
                    </li>
                    <li>
                        <strong>Stockage local « userId »</strong> : identifiant numérique de votre compte, enregistré dans
                        votre navigateur après la connexion pour retrouver votre session au rechargement de la page, et
                        effacé à la déconnexion ou lorsque la session n&apos;est plus valide.{" "}
                        <LegalMark text="[À VALIDER : qualification du stockage local « userId » comme strictement nécessaire (exempté de consentement)]" />
                    </li>
                    <li>
                        <strong>Stockage de session « accountDeleted »</strong> : simple indicateur, sans donnée
                        personnelle, posé au moment de la suppression de votre compte pour afficher la confirmation sur la
                        page d&apos;accueil, puis effacé dès son affichage.
                    </li>
                </ul>
                <p>
                    Le site n&apos;utilise ni outil de mesure d&apos;audience, ni publicité, ni bouton de partage ou contenu
                    intégré de réseaux sociaux : aucun bandeau de consentement n&apos;est donc affiché. Les liens vers
                    Instagram et YouTube de la page contact sont de simples liens ; ces services n&apos;appliquent leurs
                    propres règles que si vous les suivez. Si des cookies soumis à consentement étaient ajoutés,
                    votre accord vous serait demandé au préalable.
                </p>
            </>
        ),
    },
    {
        id: "modifications",
        title: "Modification de cette politique",
        content: (
            <p>
                Cette politique peut être mise à jour, notamment lors de l&apos;ajout d&apos;une fonctionnalité ou
                d&apos;un prestataire. La date de dernière mise à jour figure en haut de la page.
            </p>
        ),
    },
]

export default function PrivacyPolicyPage() {
    return (
        <LegalPage
            title="Politique de confidentialité"
            lastUpdated={LAST_UPDATED}
            notices={[<LegalDraftNotice key="draft" />]}
            intro={
                <p>
                    Cette page explique quelles données personnelles CMP Records collecte lorsque vous utilisez ce site
                    (compte, réservations, formulaire de contact), pourquoi, combien de temps elles sont conservées et
                    comment exercer vos droits.
                </p>
            }
            sections={sections}
        />
    )
}
