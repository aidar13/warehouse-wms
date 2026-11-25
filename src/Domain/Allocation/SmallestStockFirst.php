<?php

declare(strict_types=1);

namespace App\Domain\Allocation;

/** Bin consolidation: empty small leftovers first to free locations. */
final class SmallestStockFirst extends AbstractGreedyAllocation
{
    protected function order(array $items): array
    {
        usort($items, static fn ($a, $b): int => [$a->getQuantity(), $a->getLocation()->getCode()]
            <=> [$b->getQuantity(), $b->getLocation()->getCode()]);

        return $items;
    }
}
