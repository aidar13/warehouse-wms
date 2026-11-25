<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\LowStockNotifierInterface;

final class LowStockNotifierFactory
{
    public function __construct(
        private readonly LogLowStockNotifier $log,
        private readonly HttpLowStockNotifier $http,
    ) {
    }

    public function create(string $notificationUrl): LowStockNotifierInterface
    {
        return $notificationUrl === '' ? $this->log : $this->http;
    }
}
