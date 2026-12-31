<?php

namespace App\Shared\Infrastructure\Http\RateLimit;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Limitation de débit des routes sensibles (limites dans config/packages/rate_limiter.yaml).
 *
 * Un listener plutôt que login_throttling : /api/login est un contrôleur (AuthController::login) et non un
 * authenticator du firewall, donc login_throttling (qui écoute les échecs d'authentification du firewall)
 * ne s'appliquerait pas. Le listener couvre aussi l'inscription, le mot de passe oublié, la réservation,
 * le formulaire de contact, les opérations du compte qui vérifient le mot de passe actuel (changement de
 * mot de passe, suppression du compte) et les invitations envoyées par le studio (création d'un client, renvoi).
 *
 * Dépassement : 429, message JSON en français, en-têtes Retry-After / X-RateLimit-*.
 */
final class RateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(service: 'limiter.login')]
        private readonly RateLimiterFactoryInterface $login,
        #[Autowire(service: 'limiter.login_ip')]
        private readonly RateLimiterFactoryInterface $loginIp,
        #[Autowire(service: 'limiter.registration')]
        private readonly RateLimiterFactoryInterface $registration,
        #[Autowire(service: 'limiter.forgot_password_ip')]
        private readonly RateLimiterFactoryInterface $forgotPasswordIp,
        #[Autowire(service: 'limiter.forgot_password_email')]
        private readonly RateLimiterFactoryInterface $forgotPasswordEmail,
        #[Autowire(service: 'limiter.booking_create')]
        private readonly RateLimiterFactoryInterface $bookingCreate,
        #[Autowire(service: 'limiter.contact')]
        private readonly RateLimiterFactoryInterface $contact,
        #[Autowire(service: 'limiter.account_password')]
        private readonly RateLimiterFactoryInterface $accountPassword,
        #[Autowire(service: 'limiter.admin_user_invitation')]
        private readonly RateLimiterFactoryInterface $adminUserInvitation,
        private readonly Security $security,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            // Après le routeur (32) et le firewall (8) : la route est connue et l'utilisateur authentifié
            KernelEvents::REQUEST => ['onKernelRequest', 4],
            KernelEvents::RESPONSE => ['onKernelResponse', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !\in_array($request->getMethod(), ['POST', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $limiters = match ($request->attributes->get('_route')) {
            'api_login' => [$this->loginLimiter($request), $this->loginIp->create($this->ip($request))],
            'api_registration' => [$this->registration->create($this->ip($request))],
            'api_forgot_password' => [
                $this->forgotPasswordIp->create($this->ip($request)),
                $this->forgotPasswordEmail->create($this->emailFromBody($request)),
            ],
            'api_booking_create' => [$this->bookingCreate->create($this->userKey($request))],
            'api_contact' => [$this->contact->create($this->ip($request))],
            // Même compteur pour les deux routes : elles permettent toutes deux de tester le mot de passe du compte
            'api_me_password', 'api_me_delete' => [$this->accountPassword->create($this->userKey($request))],
            // Création d'un client par le studio et renvoi d'invitation : un e-mail par appel (même compteur)
            'admin_user_create', 'admin_user_resend_invitation' => [$this->adminUserInvitation->create($this->userKey($request))],
            default => [],
        };

        foreach ($limiters as $limiter) {
            $limit = $limiter->consume();
            if (!$limit->isAccepted()) {
                $event->setResponse($this->tooManyRequests($limit));

                return;
            }
        }
    }

    /**
     * Connexion réussie : on oublie les échecs précédents pour ce couple e-mail + IP.
     */
    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest()
            && 'api_login' === $request->attributes->get('_route')
            && Response::HTTP_OK === $event->getResponse()->getStatusCode()) {
            $this->loginLimiter($request)->reset();
        }
    }

    private function loginLimiter(Request $request): LimiterInterface
    {
        return $this->login->create($this->emailFromBody($request).'|'.$this->ip($request));
    }

    private function tooManyRequests(RateLimit $limit): JsonResponse
    {
        $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());
        $minutes = (int) ceil($retryAfter / 60);

        return new JsonResponse(
            ['message' => sprintf('Trop de tentatives. Veuillez réessayer dans %d minute%s.', $minutes, $minutes > 1 ? 's' : '')],
            Response::HTTP_TOO_MANY_REQUESTS,
            [
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) $limit->getLimit(),
                'X-RateLimit-Remaining' => (string) $limit->getRemainingTokens(),
            ],
        );
    }

    private function ip(Request $request): string
    {
        return $request->getClientIp() ?? 'unknown';
    }

    private function userKey(Request $request): string
    {
        $user = $this->security->getUser();

        // Identifiant de connexion (e-mail) : évite de dépendre de l'adaptateur SecurityUser du contexte User
        return null !== $user ? 'user-'.mb_strtolower($user->getUserIdentifier()) : 'ip-'.$this->ip($request);
    }

    /**
     * E-mail normalisé lu dans le corps JSON (chaîne vide s'il est absent).
     */
    private function emailFromBody(Request $request): string
    {
        $data = json_decode($request->getContent(), true);
        $email = \is_array($data) && \is_string($data['email'] ?? null) ? $data['email'] : '';

        return mb_strtolower(trim($email));
    }
}
