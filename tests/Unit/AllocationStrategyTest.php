<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Allocation\Allocation;
use App\Domain\Allocation\LargestStockFirst;
use App\Domain\Allocation\SmallestStockFirst;
use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use PHPUnit\Framework\TestCase;

final class AllocationStrategyTest extends TestCase
{
    /** @return list<StockItem> bins A=10, B=40, C=25 */
    private function bins(): array
    {
        $product = new Product('PALLET', 'Pallet');
        $items   = [];
        foreach (['A' => 10, 'B' => 40, 'C' => 25] as $code => $qty) {
            $item = new StockItem($product, new Location($code));
            $item->increase($qty);
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param list<Allocation> $allocations
     *
     * @return array<string, int>
     */
    private function summary(array $allocations): array
    {
        $out = [];
        foreach ($allocations as $a) {
            $out[$a->item->getLocation()->getCode()] = $a->quantity;
        }

        return $out;
    }

    public function testLargestFirstUsesFewestBins(): void
    {
        $result = (new LargestStockFirst())->allocate($this->bins(), 50);

        $this->assertSame(['B' => 40, 'C' => 10], $this->summary($result));
    }

    public function testSmallestFirstConsolidatesBins(): void
    {
        $result = (new SmallestStockFirst())->allocate($this->bins(), 50);

        $this->assertSame(['A' => 10, 'C' => 25, 'B' => 15], $this->summary($result));
    }

    public function testReturnsLessWhenStockIsShort(): void
    {
        $result = (new LargestStockFirst())->allocate($this->bins(), 500);

        $this->assertSame(75, array_sum($this->summary($result)));
    }
}
