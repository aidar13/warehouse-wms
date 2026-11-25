<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;

interface StockItemRepositoryInterface
{
    public function add(StockItem $item): void;

    public function find(Product $product, Location $location): ?StockItem;

    /**
     * Non-empty stock of a product with locations fetched (no lazy loading in loops).
     *
     * @return list<StockItem>
     */
    public function findByProduct(Product $product): array;

    public function totalQuantity(Product $product): int;
}
