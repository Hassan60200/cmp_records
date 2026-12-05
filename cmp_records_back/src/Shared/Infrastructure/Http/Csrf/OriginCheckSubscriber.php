<?php

namespace App\Shared\Infrastructure\Http\Csrf;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Protection CSRF par vérification de l'origine, pour toute requête qui modifie des données (POST, PUT, PATCH,
 * DELETE), routes publiques comprises (login, inscription, mot de passe oublié / reset, contact, logout).
 *
 * Le JWT voyage dans un cookie (BEARER) que le navigateur joint tout seul : une page tierce pourrait donc faire
 * agir l'utilisateur à son insu. SameSite=Lax bloque déjà l'envoi du cookie depuis un autre *site*, mais pas
 * depuis un sous-domaine du même site, et ne couvre pas le login CSRF (connecter la victime au compte de
 * l'attaquant). Les navigateurs envoient l'en-tête Origin sur toute requête cross-origin et sur tout envoi de
 * formulaire POST, et une page ne peut pas le falsifier : on le compare à l'origine exacte du front
 * (CORS_ALLOW_ORIGIN) et à celle de l'API elle-même.
 *
 * - Origin présent : il doit être autorisé, sinon 403 (y compris "null" : iframe sandbox, redirection).
 * - Origin absent : sans risque si la requête n'est pas authentifiée par le cookie (aucun cookie BEARER, ou
 *   en-tête Authorization présent, que le firewall lit en premier et qu'une page tierce ne peut pas ajouter) :
 *   c'est le cas des tests, de curl et des outils. Avec le cookie seul (navigateur ancien qui n'enverrait pas
 *   Origin), on se rabat sur l'origine du Referer ; sans Referer, refus.
 *
 * Exécuté après le routeur (32) et avant le firewall (8) et la limitation de débit (4) : une requête refusée ne
 * consomme pas de quota. Refus : 403 {"message": ...}, format d'erreur du back.
 */
final class OriginCheckSubscriber implements EventSubscriberInterface
{
    /** Nom du cookie du JWT (set_cookies et token_extractors.cookie dans lexik_jwt_authentication.yaml) */
    private const JWT_COOKIE = 'BEARER';

    public function __construct(
        #[Autowire('%env(CORS_ALLOW_ORIGIN)%')]
        private readonly string $allowedOrigin,
        private readonly LoggerInterface $logger,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 16]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        // GET, HEAD, OPTIONS (pré-requêtes CORS), TRACE : ne modifient rien
        if (!$event->isMainRequest() || $request->isMethodSafe()) {
            return;
        }

        $origin = $request->headers->get('Origin');
        if (null === $origin) {
            if (!$this->isAuthenticatedByCookie($request)) {
                return;
            }
            $origin = $this->refererOrigin($request);
        }

        if (null !== $origin && $this->isAllowed($origin, $request)) {
            return;
        }

        $this->logger->warning('Requête {method} {path} refusée : origine "{origin}" non autorisée.', [
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'origin' => $origin ?? '(absente)',
        ]);
        $event->setResponse(new JsonResponse(['message' => 'Origine de la requête non autorisée.'], Response::HTTP_FORBIDDEN));
    }

    private function isAuthenticatedByCookie(Request $request): bool
    {
        return $request->cookies->has(self::JWT_COOKIE) && !$request->headers->has('Authorization');
    }

    private function isAllowed(string $origin, Request $request): bool
    {
        $origin = strtolower(rtrim($origin, '/'));
        $allowed = array_filter(
            [strtolower(rtrim($this->allowedOrigin, '/')), strtolower($request->getSchemeAndHttpHost())],
            // Jamais de joker : une valeur "*" (ou vide) dans CORS_ALLOW_ORIGIN n'autorise rien
            static fn (string $candidate): bool => '' !== $candidate && '*' !== $candidate,
        );

        return \in_array($origin, $allowed, true);
    }

    /**
     * Origine (schéma://hôte[:port]) tirée du Referer, ou null s'il est absent ou illisible.
     */
    private function refererOrigin(Request $request): ?string
    {
        $parts = parse_url((string) $request->headers->get('Referer'));
        if (!\is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
