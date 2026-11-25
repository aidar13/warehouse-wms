<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\IssueStock;
use App\Application\Service\EntityLookup;
use App\Application\Service\StockLedger;
use App\Domain\Allocation\AllocationStrategyInterface;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use App\Domain\Exception\InsufficientStock;
use App\Domain\Repository\StockItemRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class IssueStockHandler
{
    public function __construct(
        private readonly EntityLookup $lookup,
        private readonly StockItemRepositoryInterface $items,
        private readonly AllocationStrategyInterface $allocation,
        private readonly StockLedger $ledger,
    ) {
    }

    /**
     * @return list<array{location: string, quantity: int}> what was picked, per bin
     */
    public function __invoke(IssueStock $command): array
    {
        $product = $this->lookup->product($command->sku);

        $picks = $command->locationCode === null
            ? $this->allocate($product, $command->quantity)
            : [[$this->explicitItem($product, $command->locationCode), $command->quantity]];

        $result = [];
        foreach ($picks as [$item, $quantity]) {
            $this->ledger->issue($item, $quantity, $command->reference);
            $result[] = ['location' => $item->getLocation()->getCode(), 'quantity' => $quantity];
        }

        return $result;
    }

    /** @return list<array{StockItem, int}> */
    private function allocate(Product $product, int $quantity): array
    {
        $allocations = $this->allocation->allocate($this->items->findByProduct($product), $quantity);
        $allocated = array_sum(array_map(static fn ($a): int => $a->quantity, $allocations));

        // All-or-nothing: nothing has been changed yet, so we can simply refuse.
        if ($allocated < $quantity) {
            throw InsufficientStock::for($product->getSku(), $quantity, $allocated);
        }

        return array_map(static fn ($a): array => [$a->item, $a->quantity], $allocations);
    }

    private function explicitItem(Product $product, string $locationCode): StockItem
    {
        return $this->ledger->itemFor($product, $this->lookup->location($locationCode));
    }
}
