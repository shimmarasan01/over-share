<?php
namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Service\JwtService;

class JwtAuthSubscriber implements EventSubscriberInterface
{
    private JwtService $jwt;

    public function __construct(JwtService $jwt)
    {
        $this->jwt = $jwt;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();

        // Allow public routes
        $publicRoutes = [
            '/api/login',
            '/api/createUser',
            '/api/feed',
            '/api/getUser',
            '/api/user',
        ];

        // Check prefix instead of exact match
        foreach ($publicRoutes as $route) {
            if (str_starts_with($path, $route)) {
                return;
            }
        }

        $authHeader = $request->headers->get('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            $event->setResponse(new JsonResponse(['error' => 'Missing token'], 401));
            return;
        }

        $jwt = substr($authHeader, 7);
        $token = $this->jwt->validateToken($jwt);

        if (!$token) {
            $event->setResponse(new JsonResponse(['error' => 'Invalid or expired token'], 401));
            return;
        }

        $userId = $token->claims()->get('userId');
        $request->attributes->set('userId', $userId);
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => 'onKernelRequest'];
    }
}
