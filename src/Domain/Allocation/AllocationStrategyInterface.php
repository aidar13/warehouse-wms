<?php

declare(strict_types=1);

namespace App\Domain\Allocation;

use App\Domain\Entity\StockItem;

interface AllocationStrategyInterface
{
    /**
     * Splits $quantity across the given stock items.
     *
     * @param list<StockItem> $items
     *
     * @return list<Allocation> allocations summing to $quantity; fewer if stock is insufficient
     */
    public function allocate(array $items, int $quantity): array;
}
