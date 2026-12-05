# cmp_records_back — API Symfony

## Commandes

```bash
composer install
php bin/console lexik:jwt:generate-keypair          # clés dans config/jwt/ (gitignorées) ; --overwrite après un changement de JWT_PASSPHRASE
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
symfony serve                                       # https://localhost:8000 (URL attendue par le front)
php bin/phpunit                                     # tests
vendor/bin/phpstan analyse --memory-limit=1G        # analyse statique (phpstan.dist.neon : niveau 5, src + tests, baseline)
php bin/console debug:router                        # routes
php bin/console app:booking:send-reminders [--dry-run]   # rappels de la veille (séances de demain, heure de Paris)
php bin/console messenger:consume scheduler_booking_reminders   # worker du Scheduler (conteneur "worker" sous Docker)
php bin/console debug:scheduler                     # tâches planifiées et prochaine exécution
```

Config locale dans `.env.local` (jamais commité) : `DATABASE_URL`, `APP_SECRET`, `JWT_PASSPHRASE`, `MAILER_DSN`, `APP_FRONTEND_URL`, `APP_EMAIL_FROM`, `APP_CONTACT_EMAIL` (destinataire des messages du formulaire de contact) et `BOOKING_REMINDER_CRON` (heure du passage quotidien des rappels, cron, heure de Paris, défaut `0 18 * * *`) (valeurs de dev dans `.env`). `APP_SECRET` et `JWT_PASSPHRASE` sont factices dans `.env` (`change_me_in_env_local`) : mettre les vraies valeurs dans `.env.local`, puis régénérer les clés JWT (`lexik:jwt:generate-keypair --overwrite`) si la passphrase change. `.env.dev` ne définit pas `APP_SECRET` (il est chargé après `.env.local`) ; `.env.test` a sa propre valeur factice.

## Architecture : hexagonale / DDD par contexte

Plus de code MVC : `src/Entity`, `src/Controller`, `src/Service`, `src/Repository` et `src/Dto` ont été supprimés.

```
src/
├── Shared/
│   ├── Domain/ValueObject/UserId            # id (INT) d'un utilisateur, partagé entre contextes
│   └── Infrastructure/Persistence/Doctrine/Type/UserIdType   # type DBAL "user_id"
│       Infrastructure/Http/RateLimit/RateLimitSubscriber      # 429 sur login, inscription, mot de passe oublié, création de réservation, contact
├── Booking/
│   ├── Domain/          # Entity/Booking, ValueObject/TimeSlot, Enum/{ServiceType, BookingStatus}, Exception/*, Repository/BookingRepositoryInterface
│   ├── Application/     # Command/{CreateBooking, CancelBookingByCustomer, CancelBookingByAdmin, SendBookingReminders}, Query/{GetBooking, ListUserBookings, ListAllBookings, ListBusySlots},
│   │                    # ReadModel/ (BookingView + BookingReadModelInterface), Port/{BookingNotifierInterface, BookingSlotLockInterface},
│   │                    # Exception/BookingSlotLockUnavailableException
│   └── Infrastructure/  # Persistence/Doctrine (repository, read model DBAL, mapping XML, BookingSchemaListener),
│                        # Http (BookingController, AdminBookingController, ServiceCatalog, BookingExceptionSubscriber),
│                        # ApiPlatform (BookingResource + provider/processor), Notification/MailerBookingNotifier,
│                        # Persistence/Doctrine/MysqlBookingSlotLock (GET_LOCK + transaction),
│                        # Console/SendBookingRemindersConsoleCommand, Scheduler/{BookingReminderSchedule, SendBookingRemindersMessage(+Handler)},
│                        # Clock/StudioClock (heure courante dans le fuseau du studio, Europe/Paris)
├── User/
│   ├── Domain/          # Entity/User, ValueObject/{Email, PhoneNumber, PersonName, ResetTokenHash}, Exception/*, Repository/UserRepositoryInterface
│   ├── Application/     # Command/{RegisterUser, UpdateProfile, RequestPasswordReset, ResetPassword, DeleteUser},
│   │                    # Query/{Authenticate, CheckResetToken, GetUser, ListUsers}, ReadModel/UserView, Port/{PasswordHasher, UserNotifier}
│   └── Infrastructure/  # Persistence/Doctrine (repository, mapping XML), Security (SecurityUser, SecurityUserProvider, SymfonyPasswordHasher),
│                        # Http (AuthController, UserController, AdminUserController, UserExceptionSubscriber),
│                        # ApiPlatform (UserResource + provider/processor), Notification/MailerUserNotifier
└── Contact/
    ├── Domain/          # Entity/ContactMessage, ValueObject/{SenderName, SenderEmail, SenderPhone, Subject, MessageBody},
    │                    # Exception/{InvalidContactMessageException, ContactMessageNotFoundException}, Repository/ContactMessageRepositoryInterface
    ├── Application/     # Command/{SendContactMessage, ChangeContactMessageReadStatus}, Query/ListContactMessages,
    │                    # ReadModel/ContactMessageView, Port/ContactNotifierInterface
    └── Infrastructure/  # Persistence/Doctrine (repository, mapping XML), Http (ContactController, AdminContactMessageController,
                         # ContactExceptionSubscriber), Notification/MailerContactNotifier
```

- Les handlers sont appelés directement par les contrôleurs / State Providers / commandes console (pas de bus Messenger pour les cas d'usage). Seule exception : le Scheduler Symfony publie `SendBookingRemindersMessage` (Infrastructure), traité par `SendBookingRemindersMessageHandler` qui appelle le cas d'usage.
- Persistance Booking : l'agrégat est mappé sur la table `booking` existante. `booking.id` (INT) reste la clé primaire : c'est le **numéro de réservation** (`Booking::getNumber()`), exposé sous la clé `"id"` par l'API ; `booking.uuid` (ajoutée par `Version20261126120000`) porte l'identité du domaine (`Booking::getId()`, UUID v4). La FK `booking.user_id -> users.id` est déclarée par `BookingSchemaListener` (pas d'association Doctrine dans le domaine).
- Persistance User : agrégat mappé sur `users`, id INT inchangé (pas encore d'UUID).
- Persistance Contact : agrégat `ContactMessage` sur sa propre table `contact_message` (`Version20261204211956`), clé primaire UUID v4 (`BINARY(16)`). `POST /api/contact` (public, corps du front : `name`, `email`, `phone` facultatif, `subject`, `message`) → 201 ; 400 `{"message", "error"}` (clé `error` lue par la page contact du front). Admin : `GET /admin/messages` (plus récents d'abord), `PATCH /admin/messages/{id}` avec `{"read": bool}` (404 si id inconnu ou non UUID). Notification au studio (`APP_CONTACT_EMAIL`, `Reply-To` = expéditeur) ; un échec d'envoi est journalisé, la requête réussit.
- Sécurité : le firewall charge un `SecurityUser` (adaptateur) via `SecurityUserProvider` ; dans un contrôleur, `$this->getUser()` renvoie un `SecurityUser` (`getId(): int`).
- Rate limiting : `config/packages/rate_limiter.yaml` (sliding window ; login 5 échecs / 5 min par e-mail+IP, remis à zéro après un succès, et 30 / 15 min par IP ; inscription 5 / h par IP ; mot de passe oublié 5 / 15 min par IP et 3 / h par e-mail ; réservation 20 / h par utilisateur ; contact 5 / h par IP), appliqué par `RateLimitSubscriber` (et non `login_throttling` : `/api/login` est un contrôleur, pas un authenticator du firewall). Réponse 429 `{"message": "Trop de tentatives…"}` + `Retry-After`.
- Mot de passe oublié : jeton aléatoire 256 bits envoyé par e-mail ; seule son empreinte SHA-256 est stockée (`users.reset_token_hash`, `ResetTokenHash`), recherche par empreinte, valable 1 h, usage unique.
- Rappel de la veille : `SendBookingRemindersHandler` sélectionne les réservations qui commencent **demain** (jour calendaire suivant `now`, dans le fuseau du studio Europe/Paris : de 00:00 inclus à 00:00 le surlendemain exclu, journées de 23 h / 25 h aux changements d'heure comprises) et sans rappel (`booking.reminder_sent_at IS NULL`, migration `Version20261204220301`). Pour chacune : `BookingNotifierInterface::bookingReminder` (template `emails/booking_reminder.html.twig`), puis `Booking::markReminderSent($at)` et enregistrement. Contrairement à la confirmation et à l'annulation, `bookingReminder` **remonte** ses échecs : le handler les journalise, ne marque pas la réservation (retentée au passage suivant) et continue avec les autres. Un rappel ne peut être marqué qu'une fois (`ReminderAlreadySentException`). Planification : `BookingReminderSchedule` (`#[AsSchedule('booking_reminders')]`, cron `%app.booking_reminder.cron%` = `BOOKING_REMINDER_CRON`, fuseau Europe/Paris, stateful sur `cache.app` avec rattrapage du dernier passage manqué), consommé par `messenger:consume scheduler_booking_reminders`. La commande `app:booking:send-reminders` renvoie un code d'erreur si un envoi a échoué. Garantie « au moins une fois » : si l'enregistrement échoue après l'envoi, le rappel repartira ; pas de verrou entre deux exécutions simultanées.
- Cycle de vie (`BookingStatus`, colonne `booking.status`, + `booking.cancelled_at`, migration `Version20261205122613` : réservations existantes → `confirmed`) : `PENDING` (réservé à l'acompte Stripe, pas encore utilisé), `CONFIRMED` (toute création aujourd'hui), `CANCELLED` (état final). **Pas de suppression physique** : `BookingRepositoryInterface` n'a plus de `remove()`. Transitions dans l'agrégat : `Booking::cancelByCustomer($now)` (refusée à moins de 48 h du début, donc aussi pour une séance commencée ou passée → `CancellationDeadlinePassedException`, 409) et `Booking::cancelByAdmin(?$now)` (toujours possible) ; annuler une réservation déjà annulée → `BookingAlreadyCancelledException` (409). Une réservation annulée **libère son créneau** : `isSlotTaken` (création sous verrou), `findBusySlots` (`GET /api/booking/slots`) et `findAwaitingReminder` (rappel de la veille) filtrent `status <> 'cancelled'` ; les listes (profil, admin, `GET /api/bookings/{id}`) renvoient toutes les réservations avec `status` et `cancelledAt`.
- Annulation client : `POST /api/bookings/{id}/cancel` ({id} = numéro, JWT) → `CancelBookingByCustomerHandler` : 200 `{message, id, status, cancelledAt}` ; 403 `{"message": "Access denied."}` si la réservation est à un autre client (`BookingNotOwnedException`, admin compris : le studio passe par DELETE) ; 404 inconnue ; 409 à moins de 48 h ou déjà annulée. E-mail de confirmation au client (`BookingNotifierInterface::bookingCancellationConfirmed`, template `emails/booking_cancellation_confirmation.html.twig`, échec journalisé sans faire échouer l'annulation).
- Annulation admin : `DELETE /api/bookings/{id}` (`ROLE_ADMIN`, `DeleteBookingProcessor` → `CancelBookingByAdminHandler`) = annulation logique, 204 comme avant ; 409 si déjà annulée. E-mail `bookingCancelled` (template `emails/booking_cancellation.html.twig`) seulement si la séance n'a pas commencé. L'heure courante vient de `StudioClock`.
- Création de réservation : `CreateBookingHandler` exécute `isSlotTaken` + `save` dans `BookingSlotLockInterface::synchronized` (verrou nommé MySQL `GET_LOCK`, pris avant la transaction, timeout 5 s → 503) ; e-mail de confirmation envoyé hors verrou.
- Les exceptions du domaine sont traduites en HTTP par `BookingExceptionSubscriber`, `UserExceptionSubscriber` et `ContactExceptionSubscriber` (mêmes codes et payloads que l'ancienne API).
- Les ressources API Platform sont des DTO (`*Resource`) déclarés dans `config/packages/api_platform.yaml` (`mapping.paths`).

## Règles DDD du projet

- `Domain/` ne dépend d'aucun framework, sauf `Symfony\Component\Uid\Uuid` (déjà utilisé). Pas d'attributs Doctrine ni API Platform dans le domaine.
- Mapping Doctrine du domaine en **XML** dans `src/<Context>/Infrastructure/Persistence/Doctrine/Mapping/`, à déclarer dans `config/packages/doctrine.yaml` (préfixe `App\<Context>\Domain`, fichiers `Entity.Xxx.orm.xml` / `ValueObject.Xxx.orm.xml`). Les entités mappées ne sont pas `final` (proxies Doctrine sous PHP < 8.4).
- Invariants dans le domaine (factories nommées, value objects immuables), pas de setters publics.
- Exceptions métier qui étendent `\DomainException`, traduites en HTTP (400/409/404) dans l'Infrastructure.
- Un cas d'usage = une Command (ou Query) + un Handler `final` avec `__invoke`.
- Identifiants : `Uuid` v4. La migration des ids `int` du legacy doit passer par une migration Doctrine explicite, à valider avec Hassan avant de l'écrire.
- Pendant la migration, garder les routes existantes compatibles pour ne pas casser le front.
- Toujours générer une migration (`make:migration` ou `doctrine:migrations:diff`) pour tout changement de schéma, et la relire.

## Tests

- `tests/Functionnal/` (orthographe existante, garder), namespace `App\Tests\Functionnal` : `ApiTestCase` (schéma recréé à chaque test, helpers `createUser`/`createAdmin` (renvoient un `App\User\Domain\Entity\User`), `createBooking` (renvoie l'agrégat Booking : utiliser `getNumber()` dans les URL), `api()` avec ou sans JWT), `AuthTest`, `AccessControlTest`, `BookingApiTest`, `UserApiTest`, `ContactApiTest`, `RateLimitTest`, `MysqlBookingSlotLockTest`, `BookingEmailTimezoneTest` (heures de séance des e-mails affichées en heure locale du studio, Twig forcé en UTC). `BookingApiTest` couvre aussi l'annulation (client : 200 / 403 / 404 / 409 à moins de 48 h / 409 deux fois ; admin : annulation logique, 409 deux fois ; créneau de nouveau réservable ; statut dans les listes). Les compteurs du rate limiter (pool `cache.rate_limiter`) sont vidés dans `ApiTestCase::setUp`. Prérequis : `doctrine:database:create --env=test` et clés JWT générées.
- Tests unitaires dans `tests/Unit/<Context>/…` — sans kernel, sans base (`Booking/Domain`, `Booking/Application`, `User/Domain`, `Contact/{Domain,Application,Infrastructure}`).
- `tests/Functionnal/` (orthographe existante, garder), namespace `App\Tests\Functionnal` : `ApiTestCase` (schéma recréé à chaque test, helpers `createUser`/`createAdmin` (renvoient un `App\User\Domain\Entity\User`), `createBooking` (renvoie l'agrégat Booking : utiliser `getNumber()` dans les URL), `api()` avec ou sans JWT), `AuthTest`, `AccessControlTest`, `BookingApiTest`, `UserApiTest`, `ContactApiTest`, `SendBookingRemindersCommandTest` (commande de rappel : e-mail envoyé, second passage sans doublon, réservation annulée ignorée, `--dry-run`), `RateLimitTest`, `MysqlBookingSlotLockTest`. Les compteurs du rate limiter (pool `cache.rate_limiter`) sont vidés dans `ApiTestCase::setUp`. Prérequis : `doctrine:database:create --env=test` et clés JWT générées.
- Tests unitaires dans `tests/Unit/<Context>/…` — sans kernel, sans base (`Booking/{Domain,Application,Infrastructure}`, `User/Domain`, `Contact/{Domain,Application,Infrastructure}`).
- CI : `.github/workflows/ci.yml` à la racine du dépôt (push/PR sur `master`) : job back (PHP 8.3, MySQL 8, clés JWT générées avec la passphrase factice de `.env`, PHPUnit, PHPStan) et job front (lint, types, build).
