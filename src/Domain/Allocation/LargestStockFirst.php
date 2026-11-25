<?php

declare(strict_types=1);

namespace App\Domain\Allocation;

/** Fewest picks: take from the fullest bins first. */
final class LargestStockFirst extends AbstractGreedyAllocation
{
    protected function order(array $items): array
    {
        usort($items, static fn ($a, $b): int => [$b->getQuantity(), $a->getLocation()->getCode()]
            <=> [$a->getQuantity(), $b->getLocation()->getCode()]);

        return $items;
    }
}
