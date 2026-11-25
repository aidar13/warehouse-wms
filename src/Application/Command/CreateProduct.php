<?php

declare(strict_types=1);

namespace App\Application\Command;

final readonly class CreateProduct
{
    public function __construct(
        public string $sku,
        public string $name,
        public int $reorderLevel = 0,
    ) {
    }
}
