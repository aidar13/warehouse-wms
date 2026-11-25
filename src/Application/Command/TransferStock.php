<?php

declare(strict_types=1);

namespace App\Application\Command;

final readonly class TransferStock
{
    public function __construct(
        public string $sku,
        public string $fromLocationCode,
        public string $toLocationCode,
        public int $quantity,
        public ?string $reference = null,
    ) {
    }
}
