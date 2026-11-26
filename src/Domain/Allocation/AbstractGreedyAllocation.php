<?php

declare(strict_types=1);

namespace App\Domain\Allocation;

use App\Domain\Entity\StockItem;

/** Template: subclasses only decide the order in which bins are emptied (DRY). */
abstract class AbstractGreedyAllocation implements AllocationStrategyInterface
{
    final public function allocate(array $items, int $quantity): array
    {
        $ordered     = $this->order($items);
        $allocations = [];
        $remaining   = $quantity;

        foreach ($ordered as $item) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, $item->getQuantity());
            if ($take > 0) {
                $allocations[] = new Allocation($item, $take);
                $remaining -= $take;
            }
        }

        return $allocations;
    }

    /**
     * @param list<StockItem> $items
     *
     * @return list<StockItem>
     */
    abstract protected function order(array $items): array;
}
