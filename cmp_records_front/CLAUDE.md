# cmp_records_front — Next.js

Next.js 16.5 (App Router, Turbopack par défaut en dev et en build), React 19.3, TypeScript strict, ESLint 9 (config flat), Node.js >= 20.9 (Node 22 dans Docker et en CI).

## Commandes

```bash
npm install
npm run dev      # http://localhost:3000 (Turbopack par défaut, plus d'option --turbopack)
npm run build    # ne lance plus le lint
npm run lint     # CLI ESLint (`eslint .`, config eslint.config.mjs) : `next lint` n'existe plus
npx tsc --noEmit # vérification des types (make typecheck-front)
npx shadcn@latest add <composant>   # ajoute un composant dans src/components/ui
```

Dans Docker : `make lint-front`, `make typecheck-front`. `next dev` écrit dans `.next/dev` et `next build` dans `.next` : les deux peuvent tourner en même temps.

L'URL de l'API vient de `NEXT_PUBLIC_API_URL` (copier `.env.example` en `.env.local`) ; par défaut `https://localhost:8000`.

## Structure

- `src/app/` — App Router : `page.tsx` (accueil), `login`, `register`, `forgot-password`, `reset-password`, `booking`, `profile`, `contact`, `admin/{bookings,users,payments,messages,charts,availability}`.
- `src/app/components/{navbar,footer,alert}/page.tsx` — composants partagés rangés à tort comme des routes (ils deviennent des pages accessibles). À déplacer vers `src/components/` lors d'un refacto.
- `src/components/ui/` — composants shadcn/ui (style new-york). Ne pas les modifier à la main sauf nécessité ; préférer composer.
- `src/components/booking/` — étapes du formulaire de réservation (service, date/heure, calendrier FullCalendar, message, envoi).
- `src/hooks/useAuth.tsx` — `AuthProvider` (monté une fois dans `app/layout.tsx`) et `useAuth()` qui lit ce contexte partagé : ne jamais recréer d'état d'auth local dans un composant. Le JWT est dans le cookie HttpOnly `BEARER` posé par `POST /api/login` (illisible en JS) : **aucun token n'est stocké ni lu côté front**. Seul `userId` (pas un secret) est gardé dans `localStorage` ; au chargement, `GET /api/users/{id}` dit si la session est valide (200 = connecté, 401/403/404 = déconnecté et `userId` effacé ; pas de `/api/me`). Les anciennes clés `jwt`, `token` et `email` sont supprimées au montage. `login(user)` reçoit l'utilisateur de la réponse du login (plus de token). `logout()` appelle `POST /api/logout` (seul le back peut effacer le cookie), puis vide l'état local même si l'appel échoue. L'expiration n'est plus connue côté client : elle se découvre par un 401. `AuthProvider` enregistre le gestionnaire de 401 d'`apiFetch` : il vide l'état et redirige vers `/login` (sauf si on y est déjà).
- `src/hooks/useBooking.ts` — toute la logique de réservation : services, horaires et fermetures (`GET /api/booking/availability`), heures proposées, détection de chevauchement côté client, dates envoyées **sans fuseau** (`YYYY-MM-DDTHH:mm:00`, fin à 24:00 envoyée comme le lendemain `T00:00:00`).
- `src/lib/studio-availability.ts` — types et calculs des horaires du studio, en heure **murale** Europe/Paris : dates `YYYY-MM-DD` et minutes depuis minuit (jamais `toISOString` ni le fuseau du navigateur ; « maintenant » = `studioNow()` via `Intl` en Europe/Paris). `slotUnavailableReason` reprend les règles de `BookableSlotPolicy` (grille `slotMinutes`, même jour, jour ouvert, dans les horaires, aucune fermeture) plus le passé et les créneaux pris ; `availableStartTimes` / `availableEndTimes` construisent les listes d'heures.
- `src/lib/api.ts` — `apiUrl()` et `apiFetch()` : client unique vers l'API, **tout appel réseau passe par `apiFetch`** (aucun `fetch` direct). Toujours `credentials: "include"` (le cookie `BEARER` part tout seul), jamais d'en-tête `Authorization`. Un 401 déclenche le gestionnaire de session expirée (`setUnauthorizedHandler`) sauf avec `auth: false`, à passer pour les routes publiques (login, logout, inscription, mot de passe oublié / reset, services, créneaux, contact) et la vérification de session : un 401 y est rendu tel quel (ex. « Identifiants invalides. » au login). CSRF : le back vérifie l'en-tête `Origin` des POST/PUT/PATCH/DELETE, que le navigateur pose lui-même sur ces requêtes cross-origin : aucun jeton ni en-tête à ajouter ; une origine refusée donne 403 `{"message": "Origine de la requête non autorisée."}` (afficher via `readApiError`).
- `src/app/admin/layout.tsx` — redirige si l'utilisateur n'est pas admin (ergonomie ; la vraie protection est côté API).
- `src/lib/utils.ts` — `cn()`.
- Alias : `@/components`, `@/hooks`, `@/lib`.

## Points connus

- **JWT en cookie** : les requêtes POST/PATCH/DELETE d'une autre origine que `CORS_ALLOW_ORIGIN` (défaut `http://localhost:3000`) sont refusées (403) et le CORS n'autorise que cette origine exacte : ouvrir le front sur `http://localhost:3000`, pas `127.0.0.1`. Le cookie est `Secure` : accepté sur `http://localhost` par Chrome et Firefox ; sous Safari, si la connexion semble réussir puis donne 401, mettre `JWT_COOKIE_SECURE=0` dans `cmp_records_back/.env.local`. `jwt-decode` n'est plus une dépendance.
- L'API exige un JWT sur `/api/*` (sauf login, inscription, `GET /api/booking/services` et `GET /api/booking/slots`) et `ROLE_ADMIN` sur `/admin/*`.
- Le calendrier charge `GET /api/booking/slots` (créneaux pris, sans donnée client) et `GET /api/booking/availability` (public, `auth: false` ; période par défaut du back : aujourd'hui → 3 mois, qui borne le calendrier `validRange` et le champ date). Aucune heure d'ouverture codée en dur : `slotMinTime` / `slotMaxTime` / `businessHours` viennent de `openingHours` ; jours fermés et fermetures en événements d'arrière-plan horodatés (titre « Fermé » / « Fermé : <motif> ») et liste des fermetures avec motif sous le calendrier ; `selectAllow` refuse jour fermé, hors horaires, fermeture, créneau pris ou passé. FullCalendar reste en fuseau `local` (heure murale conservée pour des chaînes sans offset). Le back refuse un créneau hors horaires ou sur une fermeture (400, message affiché tel quel) ou qui chevauche (409) et prend toujours le client dans le JWT.
- `admin/availability` (`useStudioSchedule`, composants `src/components/admin/{opening-hours-editor,closure-form}.tsx`) : semaine type (`GET`/`PUT /admin/opening-hours`, 7 jours envoyés), fermetures (`GET`/`POST /admin/closures`, `DELETE /admin/closures/{id}`) ; après création, les réservations confirmées chevauchées (`conflictingBookings`, non annulées par le back) s'affichent avec un bouton d'annulation (`requestAdminCancellation` de `useAdminBookings`, `DELETE /api/bookings/{id}`).
- `admin/payments` : données simulées en dur.
- `admin/charts` (tableau de bord) lit `GET /admin/stats` (`useAdminStats`) : chiffres clés, graphiques chart.js (`src/components/admin/stats-charts.tsx`), prochaines réservations, créneaux populaires ; sélecteur 3 / 6 / 12 mois (6 mois = sans paramètres, défaut du back ; sinon `from`/`to` calculés en date locale, jamais `toISOString`). `revenue` toujours `null` (affiché « — ») ; « nouveaux clients » vaut 0 pour les comptes antérieurs à la date d'inscription.
- `contact` envoie le formulaire à `POST /api/contact` (`useContactForm`) ; `admin/messages` lit `GET /admin/messages` et bascule lu / non lu par `PATCH /admin/messages/{id}` (`useAdminMessages`).
- Réservations (`src/lib/bookings.ts`) : deux notions distinctes. `BookingStatus` (`pending` | `confirmed` | `cancelled`, champs `status` et `cancelledAt`) vient du back ; `BookingTiming` (`upcoming` | `past`, champ `timing`) est calculé côté front à partir de la date. Une réservation annulée reste dans les listes et n'est pas comptée dans « À venir » / « Passées ».
- Annulation : le client passe par `POST /api/bookings/{id}/cancel` (`useUserBookings.cancelBooking`), l'admin par `DELETE /api/bookings/{id}` (`requestAdminCancellation` dans `useAdminBookings`, 204 sans corps : la ligne passe à `cancelled` localement). `canCustomerCancel` (non annulée et début dans 48 h ou plus) ne sert qu'à afficher le bouton : le back reste la référence, afficher son message en cas de 409.
- Presque tout est en composants client (`"use client"`).
- **Next.js 16** : les API de requête (`params`, `searchParams`, `cookies()`, `headers()`, `draftMode()`) ne sont plus qu'asynchrones dans les pages, layouts et routes serveur (`await props.params`) ; côté client, `reset-password` lit le token avec `useSearchParams()`. `next/image` : seule la qualité 75 est autorisée par défaut (`images.qualities`) et une source locale avec query string exige `images.localPatterns`.
- Lint : `eslint-plugin-react-hooks` 7 (apporté par eslint-config-next 16) ajoute des règles React Compiler ; `react-hooks/set-state-in-effect` est en avertissement dans `eslint.config.mjs` car le chargement au montage des hooks de données (`useEffect(() => { void refresh() })`) le déclenche, à refactorer à part. ESLint reste en 9 : eslint-plugin-react, -import et -jsx-a11y n'acceptent pas encore ESLint 10.
- `next dev` génère `AGENTS.md` (blocs gérés par Next.js), ignoré par git ; désactivable par `agentRules: false` et `experimental.agentUpgrade: false` dans `next.config.ts`.

## Conventions

- TypeScript strict, pas de `any`. Les types d'API sont alignés sur les réponses réelles du back : `user:read` pour `/api/users`, mais la plupart des endpoints consommés (`/bookings/user/{id}`, `/booking/services`, `/admin/*`) renvoient des `JsonResponse` construites à la main (ex. `service: {name}`, dates `Y-m-d H:i:s`) — lire le contrôleur ou le service.
- Composants en PascalCase dans des fichiers kebab-case (convention shadcn existante).
- Styles uniquement en Tailwind + `cn()` ; icônes `lucide-react`.
- Textes de l'interface en français.
- Logique de données dans les hooks, composants d'affichage aussi simples que possible.
