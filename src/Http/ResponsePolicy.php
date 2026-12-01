<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ResponsePolicy
{
    public function __construct(private readonly Origins $origins)
    {
    }

    #[AsEventListener(priority: 128)]
    public function preflight(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->isMethod('OPTIONS') || !$this->isPublicApi($request->getPathInfo())) {
            return;
        }

        $event->setResponse($this->origins->allows($request->headers->get('Origin'))
            ? new Response('', 204, [
                'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type',
            ])
            : new JsonResponse(['error' => 'Origine non autorisée.'], 403));
    }

    #[AsEventListener(priority: -16)]
    public function apiError(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/v1/')) {
            return;
        }
        $error = $event->getThrowable();
        if ($error instanceof HttpExceptionInterface && $error->getStatusCode() < 500) {
            $event->setResponse(new JsonResponse(['error' => $error->getMessage() ?: 'Requête refusée.'], $error->getStatusCode(), $error->getHeaders()));
        }
    }

    #[AsEventListener]
    public function headers(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        $request = $event->getRequest();
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

        if ($this->isPublicApi($request->getPathInfo())) {
            $response->setVary('Origin', false);
            $origin = $request->headers->get('Origin');
            if ($this->origins->allows($origin)) {
                $response->headers->set('Access-Control-Allow-Origin', $origin);
            }
        }
    }

    private function isPublicApi(string $path): bool
    {
        return in_array($path, ['/v1/site', '/v1/consents', '/v1/consents/restore', '/v1/requests'], true)
            || str_starts_with($path, '/v1/legal/');
    }
}
