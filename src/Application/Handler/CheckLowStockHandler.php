<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Notification\LowStockNotifierInterface;
use App\Application\Service\EntityLookup;
use App\Domain\Event\StockLevelChanged;
use App\Domain\Repository\StockItemRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Runs in the worker: re-reads the committed total and alerts when it is below the reorder level. */
#[AsMessageHandler(bus: 'event.bus')]
final class CheckLowStockHandler
{
    public function __construct(
        private readonly EntityLookup $lookup,
        private readonly StockItemRepositoryInterface $items,
        private readonly LowStockNotifierInterface $notifier,
    ) {
    }

    public function __invoke(StockLevelChanged $event): void
    {
        $product = $this->lookup->product($event->sku);
        $total = $this->items->totalQuantity($product);

        if ($product->isBelowReorderLevel($total)) {
            $this->notifier->notify($product->getSku(), $product->getName(), $total, $product->getReorderLevel());
        }
    }
}
