<?php

namespace App\User\Infrastructure\Security;

use Lexik\Bundle\JWTAuthenticationBundle\Security\Http\Cookie\JWTCookieProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Cookie BEARER qui transporte le JWT (HttpOnly, SameSite=Lax, Path=/, Secure, durée = token_ttl).
 *
 * Les attributs viennent d'une seule source, set_cookies.BEARER (config/packages/lexik_jwt_authentication.yaml),
 * pour la pose (login) comme pour la suppression (logout) : un navigateur n'efface un cookie que si le nom, le
 * Path et le Domain correspondent, et refuse un Set-Cookie Secure / SameSite incohérent.
 */
final class JwtCookieFactory
{
    public function __construct(
        #[Autowire(service: 'lexik_jwt_authentication.cookie_provider.BEARER')]
        private readonly JWTCookieProvider $cookieProvider,
    ) {}

    public function issue(string $jwt): Cookie
    {
        return $this->cookieProvider->createCookie($jwt);
    }

    /**
     * Cookie vide expiré (Max-Age=0) avec les mêmes attributs que celui posé au login.
     */
    public function expire(): Cookie
    {
        // Le provider exige un JWT à trois segments : on part d'un cookie factice pour lire les attributs configurés
        $reference = $this->cookieProvider->createCookie('expired.expired.expired');

        return Cookie::create(
            $reference->getName(),
            null,
            1,
            $reference->getPath(),
            $reference->getDomain(),
            $reference->isSecure(),
            $reference->isHttpOnly(),
            false,
            $reference->getSameSite(),
            $reference->isPartitioned(),
        );
    }
}
