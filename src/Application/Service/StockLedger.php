<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use App\Domain\Entity\StockMovement;
use App\Domain\Enum\MovementType;
use App\Domain\Event\StockLevelChanged;
use App\Domain\Repository\StockItemRepositoryInterface;
use App\Domain\Repository\StockMovementRepositoryInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * The only place that changes stock quantities. Every operation writes a movement
 * and announces the change, so handlers stay thin and the rules live in one spot.
 */
final class StockLedger
{
    public function __construct(
        private readonly StockItemRepositoryInterface $items,
        private readonly StockMovementRepositoryInterface $movements,
        private readonly MessageBusInterface $eventBus,
    ) {
    }

    public function receive(Product $product, Location $to, int $quantity, ?string $reference): StockMovement
    {
        $this->itemFor($product, $to)->increase($quantity);

        return $this->record(new StockMovement(MovementType::Receipt, $product, $quantity, null, $to, $reference));
    }

    public function issue(StockItem $item, int $quantity, ?string $reference): StockMovement
    {
        $item->decrease($quantity);

        return $this->record(new StockMovement(
            MovementType::Issue,
            $item->getProduct(),
            $quantity,
            $item->getLocation(),
            null,
            $reference,
        ));
    }

    public function transfer(Product $product, Location $from, Location $to, int $quantity, ?string $reference): StockMovement
    {
        $this->itemFor($product, $from)->decrease($quantity);
        $this->itemFor($product, $to)->increase($quantity);

        return $this->record(new StockMovement(MovementType::Transfer, $product, $quantity, $from, $to, $reference));
    }

    public function itemFor(Product $product, Location $location): StockItem
    {
        $item = $this->items->find($product, $location);

        if ($item === null) {
            $item = new StockItem($product, $location);
            $this->items->add($item);
        }

        return $item;
    }

    private function record(StockMovement $movement): StockMovement
    {
        $this->movements->add($movement);

        // Leaves for the async transport only after the surrounding DB transaction has committed.
        $this->eventBus->dispatch(
            new Envelope(new StockLevelChanged($movement->getProduct()->getSku()), [new DispatchAfterCurrentBusStamp()]),
        );

        return $movement;
    }
}
