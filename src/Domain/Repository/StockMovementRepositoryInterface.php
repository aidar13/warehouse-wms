<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\StockMovement;

interface StockMovementRepositoryInterface
{
    public function add(StockMovement $movement): void;

    /**
     * Newest first, with product and locations fetched.
     *
     * @return list<StockMovement>
     */
    public function latest(int $limit, ?string $sku = null): array;
}
