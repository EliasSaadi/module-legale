<?php

declare(strict_types=1);

namespace App\Security;

use App\Domain\Problem;
use Symfony\Component\HttpFoundation\Request;

final class Connector
{
    public function __construct(
        #[\SensitiveParameter] private readonly string $connectorToken,
        #[\SensitiveParameter] private readonly string $adminPassword,
    ) {
    }

    public function enabled(): bool
    {
        return strlen($this->connectorToken) >= 32 && !hash_equals($this->adminPassword, $this->connectorToken);
    }

    public function authenticate(Request $request): void
    {
        $authorization = $request->headers->get('Authorization', '');
        if (!$this->enabled() || !preg_match('/^Bearer ([!-~]+)$/D', $authorization, $match)
            || !hash_equals($this->connectorToken, $match[1])) {
            throw new Problem('Jeton de connecteur requis.', 401);
        }
    }
}
