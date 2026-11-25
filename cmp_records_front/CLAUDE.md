# cmp_records_front — Next.js

## Commandes

```bash
npm install
npm run dev      # http://localhost:3000 (Turbopack)
npm run build
npm run lint
npx shadcn@latest add <composant>   # ajoute un composant dans src/components/ui
```

L'API est attendue sur `https://localhost:8000` (back Symfony).

## Structure

- `src/app/` — App Router : `page.tsx` (accueil), `login`, `register`, `forgot-password`, `reset-password`, `booking`, `profile`, `contact`, `admin/{bookings,users,payments,messages,charts}`.
- `src/app/components/{navbar,footer,alert}/page.tsx` — composants partagés rangés à tort comme des routes (ils deviennent des pages accessibles). À déplacer vers `src/components/` lors d'un refacto.
- `src/components/ui/` — composants shadcn/ui (style new-york). Ne pas les modifier à la main sauf nécessité ; préférer composer.
- `src/components/booking/` — étapes du formulaire de réservation (service, date/heure, calendrier FullCalendar, message, envoi).
- `src/hooks/useAuth.ts` — état d'auth : JWT décodé avec `jwt-decode`, puis `GET /api/users/{id}`.
- `src/hooks/useBooking.ts` — toute la logique de réservation : services, créneaux de 30 min, détection de chevauchement côté client, dates envoyées **sans fuseau** (`YYYY-MM-DDTHH:mm:00`).
- `src/lib/utils.ts` — `cn()`.
- Alias : `@/components`, `@/hooks`, `@/lib`.

## Points connus

- URL de l'API en dur dans ~10 fichiers → à centraliser (`NEXT_PUBLIC_API_URL` + un client `src/lib/api.ts`).
- Les pages admin `bookings` et `users` appellent l'API **sans** header `Authorization`.
- `admin/payments`, `admin/messages`, `admin/charts` : données simulées en dur.
- `contact` appelle `/api/contact`, qui n'existe pas côté back.
- Presque tout est en composants client (`"use client"`).

## Conventions

- TypeScript strict, pas de `any`. Les types d'API sont alignés sur les groupes de sérialisation Symfony (`user:read`, `booking:read`).
- Composants en PascalCase dans des fichiers kebab-case (convention shadcn existante).
- Styles uniquement en Tailwind + `cn()` ; icônes `lucide-react`.
- Textes de l'interface en français.
- Logique de données dans les hooks, composants d'affichage aussi simples que possible.
