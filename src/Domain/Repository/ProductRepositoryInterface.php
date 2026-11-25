<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Product;

interface ProductRepositoryInterface
{
    public function add(Product $product): void;

    public function findBySku(string $sku): ?Product;
}
