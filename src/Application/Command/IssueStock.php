<?php

declare(strict_types=1);

namespace App\Application\Command;

final readonly class IssueStock
{
    /** @param string|null $locationCode null = let the allocation strategy choose bins */
    public function __construct(
        public string $sku,
        public int $quantity,
        public ?string $locationCode = null,
        public ?string $reference = null,
    ) {
    }
}
