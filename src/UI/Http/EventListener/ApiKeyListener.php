<?php

declare(strict_types=1);

namespace App\UI\Http\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener(event: 'kernel.request', priority: 32)]
final readonly class ApiKeyListener
{
    public function __construct(private string $apiKey)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path    = $request->getPathInfo();

        if (!$event->isMainRequest() || !str_starts_with($path, '/api') || str_starts_with($path, '/api/doc')) {
            return;
        }

        $given = $request->headers->get('X-Api-Key', '');

        if ($this->apiKey === '' || !hash_equals($this->apiKey, $given)) {
            $event->setResponse(new JsonResponse(['message' => 'Unauthorized.'], 401));
        }
    }
}
