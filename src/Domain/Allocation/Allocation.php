<?php

declare(strict_types=1);

namespace App\Domain\Allocation;

use App\Domain\Entity\StockItem;

/** "Take $quantity from this stock item." */
final readonly class Allocation
{
    public function __construct(
        public StockItem $item,
        public int $quantity,
    ) {
    }
}
