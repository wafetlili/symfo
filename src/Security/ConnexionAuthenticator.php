<?php

namespace App\Security;

use App\Entity\User; // Assurez-vous que cette entité est importée
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class ConnexionAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->getPayload()->getString('email');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->getPayload()->getString('password')),
            [
                new CsrfTokenBadge('authenticate', $request->getPayload()->getString('_csrf_token')),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $user = $token->getUser();
        $roles = $user->getRoles();

        // 1. PRIORITÉ ADMIN : Redirection immédiate si l'utilisateur est admin.
        if (in_array('ROLE_ADMIN', $roles, true)) {
            // S'assurer que le targetPath est purgé pour éviter les problèmes après la redirection.
            if ($this->getTargetPath($request->getSession(), $firewallName)) {
                $this->removeTargetPath($request->getSession(), $firewallName);
            }
            return new RedirectResponse($this->urlGenerator->generate('app_admin_dashboard'));
        }

        // 2. UTILISATEUR STANDARD : Gère le targetPath s'il n'est pas admin.
        $targetPath = $this->getTargetPath($request->getSession(), $firewallName);

        if ($targetPath) {
            // Si le targetPath est la zone admin, nous l'ignorons pour éviter le 403.
            // On vérifie si l'URL contient la route admin.
            if (str_contains($targetPath, $this->urlGenerator->generate('app_admin_dashboard'))) {
                // Le targetPath est purgé pour ne pas boucler.
                $this->removeTargetPath($request->getSession(), $firewallName);
            } else {
                // Le targetPath est une zone accessible (ex: /cours, /user).
                return new RedirectResponse($targetPath);
            }
        }

        // 3. FALLBACK : Redirection par défaut pour ROLE_USER
        // Atteint si aucun targetPath n'existait, ou s'il pointait vers /admin.
        return new RedirectResponse($this->urlGenerator->generate('user_dashboard'));
    }


    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}