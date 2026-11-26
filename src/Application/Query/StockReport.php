<?php

declare(strict_types=1);

namespace App\Application\Query;

use App\Application\Service\EntityLookup;
use App\Domain\Repository\StockItemRepositoryInterface;
use App\Domain\Repository\StockMovementRepositoryInterface;

/** Read side: shapes data for the API, no business rules here. */
final readonly class StockReport
{
    public function __construct(
        private EntityLookup $lookup,
        private StockItemRepositoryInterface $items,
        private StockMovementRepositoryInterface $movements,
    ) {
    }

    /**
     * @return array{sku: string, name: string, reorder_level: int, total: int, locations: list<array{code: string, quantity: int}>}
     */
    public function forProduct(string $sku): array
    {
        $product   = $this->lookup->product($sku);
        $locations = array_map(
            static fn($item): array => ['code' => $item->getLocation()->getCode(), 'quantity' => $item->getQuantity()],
            $this->items->findByProduct($product),
        );

        return [
            'sku'           => $product->getSku(),
            'name'          => $product->getName(),
            'reorder_level' => $product->getReorderLevel(),
            'total'         => array_sum(array_column($locations, 'quantity')),
            'locations'     => $locations,
        ];
    }

    /**
     * @return list<array{id: string, type: string, sku: string, quantity: int, from: string|null, to: string|null, reference: string|null, occurred_at: string}>
     */
    public function recentMovements(int $limit, ?string $sku): array
    {
        if ($sku !== null) {
            $this->lookup->product($sku);
        }

        return array_map(static fn($m): array => [
            'id'          => $m->getId()->toRfc4122(),
            'type'        => $m->getType()->value,
            'sku'         => $m->getProduct()->getSku(),
            'quantity'    => $m->getQuantity(),
            'from'        => $m->getFromLocation()?->getCode(),
            'to'          => $m->getToLocation()?->getCode(),
            'reference'   => $m->getReference(),
            'occurred_at' => $m->getOccurredAt()->format(\DATE_ATOM),
        ], $this->movements->latest($limit, $sku));
    }
}
