<?php

namespace App\User\Infrastructure\Security;

use Lexik\Bundle\JWTAuthenticationBundle\Security\Authenticator\JWTAuthenticator as LexikJwtAuthenticator;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\TokenExtractor\TokenExtractorInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\AccessMapInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Authenticator JWT du firewall main (Lexik), qui ignore un token invalide ou expiré sur une route publique.
 *
 * Le navigateur joint le cookie BEARER à toutes les requêtes vers l'API. Lexik tente l'authentification dès
 * qu'un token est présent et répond 401 s'il est expiré ou invalide, même sur une route PUBLIC_ACCESS : un cookie
 * périmé (horloge du poste en retard sur le serveur, clés JWT régénérées après un changement de JWT_PASSPHRASE)
 * empêcherait alors de se reconnecter, de se déconnecter ou de consulter les créneaux. Sur une route publique
 * (access_control), l'échec est donc ignoré et la requête continue en anonyme ; ailleurs, 401 inchangé.
 *
 * Déclaré dans config/services.yaml (enfant de lexik_jwt_authentication.security.jwt_authenticator) et branché
 * par security.yaml (jwt.authenticator).
 */
final class JwtAuthenticator extends LexikJwtAuthenticator
{
    /**
     * @param UserProviderInterface<SecurityUser> $userProvider
     */
    public function __construct(
        JWTTokenManagerInterface $jwtManager,
        EventDispatcherInterface $eventDispatcher,
        TokenExtractorInterface $tokenExtractor,
        UserProviderInterface $userProvider,
        ?TranslatorInterface $translator,
        private readonly AccessMapInterface $accessMap,
    ) {
        parent::__construct($jwtManager, $eventDispatcher, $tokenExtractor, $userProvider, $translator);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        [$attributes] = $this->accessMap->getPatterns($request);
        if ([AuthenticatedVoter::PUBLIC_ACCESS] === $attributes) {
            return null;
        }

        return parent::onAuthenticationFailure($request, $exception);
    }
}
