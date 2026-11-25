<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Exception\EntityNotFound;
use App\Domain\Repository\LocationRepositoryInterface;
use App\Domain\Repository\ProductRepositoryInterface;

/** "Find or fail" in one place so handlers do not repeat null checks. */
final class EntityLookup
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly LocationRepositoryInterface $locations,
    ) {
    }

    public function product(string $sku): Product
    {
        return $this->products->findBySku($sku) ?? throw EntityNotFound::product($sku);
    }

    public function location(string $code): Location
    {
        return $this->locations->findByCode($code) ?? throw EntityNotFound::location($code);
    }
}
