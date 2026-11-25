<?php

declare(strict_types=1);

namespace App\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateProductRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 64)]
        #[Assert\Regex('/^[A-Z0-9\-]+$/', message: 'SKU may contain only A-Z, 0-9 and "-".')]
        public string $sku = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $name = '',
        #[Assert\PositiveOrZero]
        public int $reorderLevel = 0,
    ) {
    }
}
