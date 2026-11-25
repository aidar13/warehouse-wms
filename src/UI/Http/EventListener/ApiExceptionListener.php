<?php

declare(strict_types=1);

namespace App\UI\Http\EventListener;

use App\Domain\Exception\DomainException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/** One place that turns exceptions into the API's JSON error format. */
#[AsEventListener(event: 'kernel.exception')]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $e = $event->getThrowable();

        if ($e instanceof DomainException) {
            $event->setResponse(new JsonResponse(['message' => $e->getMessage()], $e->httpStatus()));

            return;
        }

        $validation = $e->getPrevious();
        if ($validation instanceof ValidationFailedException) {
            $errors = [];
            foreach ($validation->getViolations() as $violation) {
                $errors[$violation->getPropertyPath()][] = (string) $violation->getMessage();
            }
            $event->setResponse(new JsonResponse(['message' => 'Validation failed.', 'errors' => $errors], 422));

            return;
        }

        if ($e instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse(['message' => $e->getMessage()], $e->getStatusCode()));
        }
    }
}
