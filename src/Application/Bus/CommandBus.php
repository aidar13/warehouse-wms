<?php

declare(strict_types=1);

namespace App\Application\Bus;

use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/** Thin façade: returns the handler's result and unwraps Messenger's exception wrapper. */
final class CommandBus
{
    public function __construct(private readonly MessageBusInterface $commandBus)
    {
    }

    public function dispatch(object $command): mixed
    {
        try {
            $envelope = $this->commandBus->dispatch($command);
        } catch (HandlerFailedException $e) {
            throw $e->getWrappedExceptions()[array_key_first($e->getWrappedExceptions())] ?? $e;
        }

        return $envelope->last(HandledStamp::class)?->getResult();
    }
}
