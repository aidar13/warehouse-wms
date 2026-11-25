<?php

declare(strict_types=1);

namespace App\Application\Command;

final readonly class ReceiveStock
{
    public function __construct(
        public string $sku,
        public string $locationCode,
        public int $quantity,
        public ?string $reference = null,
    ) {
    }
}
