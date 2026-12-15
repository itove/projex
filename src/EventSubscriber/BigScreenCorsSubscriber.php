<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class BigScreenCorsSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 250],
            KernelEvents::RESPONSE => ['onKernelResponse', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->isBigScreenPath($request) || !$request->isMethod('OPTIONS')) {
            return;
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $this->applyCorsHeaders($request, $response);
        $event->setResponse($response);
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->isBigScreenPath($request)) {
            return;
        }

        $this->applyCorsHeaders($request, $event->getResponse());
    }

    private function isBigScreenPath(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api/bigscreen');
    }

    private function applyCorsHeaders(Request $request, Response $response): void
    {
        $configured = trim((string) ($_ENV['BIGSCREEN_ALLOWED_ORIGINS'] ?? $_SERVER['BIGSCREEN_ALLOWED_ORIGINS'] ?? '*'));
        $origin = (string) $request->headers->get('Origin', '');

        if ($configured === '' || $configured === '*') {
            $response->headers->set('Access-Control-Allow-Origin', '*');
        } elseif ($origin !== '') {
            $allowed = array_map('trim', explode(',', $configured));
            if (in_array($origin, $allowed, true)) {
                $response->headers->set('Access-Control-Allow-Origin', $origin);
                $response->headers->set('Vary', 'Origin', false);
            }
        }

        $response->headers->set('Access-Control-Allow-Methods', 'GET, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-BigScreen-Key');
        $response->headers->set('Access-Control-Max-Age', '3600');
    }
}
