<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\ReceiveStock;
use App\Application\Service\EntityLookup;
use App\Application\Service\StockLedger;
use App\Domain\Entity\StockMovement;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class ReceiveStockHandler
{
    public function __construct(
        private readonly EntityLookup $lookup,
        private readonly StockLedger $ledger,
    ) {
    }

    public function __invoke(ReceiveStock $command): StockMovement
    {
        return $this->ledger->receive(
            $this->lookup->product($command->sku),
            $this->lookup->location($command->locationCode),
            $command->quantity,
            $command->reference,
        );
    }
}
