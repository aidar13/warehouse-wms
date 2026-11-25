<?php

declare(strict_types=1);

namespace App\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReceiveStockRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $sku = '',
        #[Assert\NotBlank]
        public string $locationCode = '',
        #[Assert\Positive]
        public int $quantity = 0,
        #[Assert\Length(max: 128)]
        public ?string $reference = null,
    ) {
    }
}
