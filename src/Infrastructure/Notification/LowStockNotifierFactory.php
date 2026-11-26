<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\LowStockNotifierInterface;

final readonly class LowStockNotifierFactory
{
    public function __construct(
        private LogLowStockNotifier $log,
        private HttpLowStockNotifier $http,
    ) {
    }

    public function create(string $notificationUrl): LowStockNotifierInterface
    {
        return $notificationUrl === '' ? $this->log : $this->http;
    }
}
