<?php

declare(strict_types=1);

namespace App\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class IssueStockRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $sku = '',
        #[Assert\Positive]
        public int $quantity = 0,
        /** Omit to let the allocation strategy pick bins. */
        public ?string $locationCode = null,
        #[Assert\Length(max: 128)]
        public ?string $reference = null,
    ) {
    }
}
