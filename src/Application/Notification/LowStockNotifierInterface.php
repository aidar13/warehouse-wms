<?php

declare(strict_types=1);

namespace App\Application\Notification;

interface LowStockNotifierInterface
{
    public function notify(string $sku, string $name, int $total, int $reorderLevel): void;
}
