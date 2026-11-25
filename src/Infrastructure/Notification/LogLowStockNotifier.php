<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\LowStockNotifierInterface;
use Psr\Log\LoggerInterface;

final class LogLowStockNotifier implements LowStockNotifierInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function notify(string $sku, string $name, int $total, int $reorderLevel): void
    {
        $this->logger->warning('Low stock', ['sku' => $sku, 'name' => $name, 'total' => $total, 'reorder_level' => $reorderLevel]);
    }
}
