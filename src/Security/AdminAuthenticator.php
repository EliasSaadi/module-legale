<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

final class AdminAuthenticator extends AbstractLoginFormAuthenticator
{
    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        #[\SensitiveParameter] private readonly string $adminPassword,
    ) {
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urls->generate('legal_admin_login');
    }

    public function authenticate(Request $request): Passport
    {
        return new Passport(
            new UserBadge('admin'),
            new CustomCredentials(
                fn (string $password): bool => strlen($this->adminPassword) >= 16
                    && hash_equals($this->adminPassword, $password),
                $request->request->getString('_password'),
            ),
            [new CsrfTokenBadge('authenticate', $request->request->getString('_csrf_token'))],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return new RedirectResponse($this->urls->generate('legal_admin'), Response::HTTP_SEE_OTHER);
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (str_starts_with($request->getPathInfo(), '/v1/admin/')) {
            return new JsonResponse(['error' => 'Connexion requise.'], Response::HTTP_UNAUTHORIZED);
        }

        return parent::start($request, $authException);
    }
}
