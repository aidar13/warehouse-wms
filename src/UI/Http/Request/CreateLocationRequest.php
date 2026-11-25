<?php

declare(strict_types=1);

namespace App\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateLocationRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Regex('/^[A-Z0-9]+(-[A-Z0-9]+)*$/', message: 'Code looks like "A-01-02".')]
        #[Assert\Length(max: 32)]
        public string $code = '',
        #[Assert\Length(max: 255)]
        public ?string $description = null,
    ) {
    }
}
