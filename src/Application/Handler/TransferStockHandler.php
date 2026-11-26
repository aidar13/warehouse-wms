<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\TransferStock;
use App\Application\Service\EntityLookup;
use App\Application\Service\StockLedger;
use App\Domain\Entity\StockMovement;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class TransferStockHandler
{
    public function __construct(
        private EntityLookup $lookup,
        private StockLedger $ledger,
    ) {
    }

    public function __invoke(TransferStock $command): StockMovement
    {
        return $this->ledger->transfer(
            $this->lookup->product($command->sku),
            $this->lookup->location($command->fromLocationCode),
            $this->lookup->location($command->toLocationCode),
            $command->quantity,
            $command->reference,
        );
    }
}
