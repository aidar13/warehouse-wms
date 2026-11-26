<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Allocation\AllocationStrategyInterface;
use App\Domain\Allocation\LargestStockFirst;
use App\Domain\Allocation\SmallestStockFirst;

final readonly class AllocationStrategyFactory
{
    public function __construct(
        private LargestStockFirst $largest,
        private SmallestStockFirst $smallest,
    ) {
    }

    public function create(string $name): AllocationStrategyInterface
    {
        return match ($name) {
            'largest_first'  => $this->largest,
            'smallest_first' => $this->smallest,
            default          => throw new \InvalidArgumentException("Unknown allocation strategy '{$name}'."),
        };
    }
}
