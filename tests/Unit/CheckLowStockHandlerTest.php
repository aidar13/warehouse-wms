<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Handler\CheckLowStockHandler;
use App\Application\Notification\LowStockNotifierInterface;
use App\Application\Service\EntityLookup;
use App\Domain\Entity\Product;
use App\Domain\Event\StockLevelChangedEvent;
use App\Domain\Repository\LocationRepositoryInterface;
use App\Domain\Repository\ProductRepositoryInterface;
use App\Domain\Repository\StockItemRepositoryInterface;
use PHPUnit\Framework\TestCase;

/** Shows the benefit of programming against interfaces: the handler is tested with stubs, no database. */
final class CheckLowStockHandlerTest extends TestCase
{
    private function handler(int $total, LowStockNotifierInterface $notifier): CheckLowStockHandler
    {
        $product = new Product('BOX-M', 'Box M', 100);

        $products = $this->createStub(ProductRepositoryInterface::class);
        $products->method('findBySku')->willReturn($product);

        $items = $this->createStub(StockItemRepositoryInterface::class);
        $items->method('totalQuantity')->willReturn($total);

        return new CheckLowStockHandler(
            new EntityLookup($products, $this->createStub(LocationRepositoryInterface::class)),
            $items,
            $notifier,
        );
    }

    public function testNotifiesWhenBelowReorderLevel(): void
    {
        $notifier = $this->createMock(LowStockNotifierInterface::class);
        $notifier->expects($this->once())->method('notify')->with('BOX-M', 'Box M', 40, 100);

        ($this->handler(40, $notifier))(new StockLevelChangedEvent('BOX-M'));
    }

    public function testStaysSilentWhenStockIsEnough(): void
    {
        $notifier = $this->createMock(LowStockNotifierInterface::class);
        $notifier->expects($this->never())->method('notify');

        ($this->handler(100, $notifier))(new StockLevelChangedEvent('BOX-M'));
    }
}
