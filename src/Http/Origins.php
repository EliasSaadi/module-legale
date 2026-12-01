<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Problem;
use Symfony\Component\HttpFoundation\Request;

final class Origins
{
    private readonly string $publicEndpoint;
    private readonly string $siteEndpoint;
    private readonly array $allowed;

    public function __construct(string $publicOrigin, string $siteOrigin, string $extraOrigins)
    {
        $this->publicEndpoint = self::canonical($publicOrigin);
        $this->siteEndpoint = self::canonical($siteOrigin);
        $allowed = [$this->publicEndpoint, $this->siteEndpoint];
        foreach (explode(',', $extraOrigins) as $entry) {
            if ('' !== trim($entry)) {
                $allowed[] = self::canonical(trim($entry));
            }
        }
        $this->allowed = array_unique($allowed);
    }

    public function site(): string
    {
        return $this->siteEndpoint;
    }

    public function allows(?string $origin): bool
    {
        return $origin !== null && in_array($origin, $this->allowed, true);
    }

    public function requireAllowed(Request $request): string
    {
        $origin = $request->headers->get('Origin');
        if (!$this->allows($origin)) {
            throw new Problem('Origine non autorisée.', 403);
        }

        return $origin;
    }

    public function protectAdmin(Request $request): void
    {
        $origin = $request->headers->get('Origin');
        if ($origin !== null && $origin !== $this->publicEndpoint) {
            throw new Problem('Origine non autorisée.', 403);
        }
    }

    private static function canonical(string $value): string
    {
        $parts = parse_url($value);
        $scheme = strtolower(is_array($parts) ? ($parts['scheme'] ?? '') : '');
        if (!is_array($parts) || !in_array($scheme, ['http', 'https'], true)
            || empty($parts['host']) || !in_array($parts['path'] ?? '', ['', '/'], true)
            || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])
            || isset($parts['pass']) || preg_match('/[\x00-\x20\\\\]/', $value)) {
            throw new \InvalidArgumentException('Domaine invalide. Indique une origine HTTP(S) sans chemin.');
        }
        $port = $parts['port'] ?? null;
        $defaultPort = $scheme === 'https' ? 443 : 80;

        return $scheme.'://'.strtolower($parts['host']).($port && $port !== $defaultPort ? ':'.$port : '');
    }
}
