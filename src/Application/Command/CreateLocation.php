<?php

declare(strict_types=1);

namespace App\Application\Command;

final readonly class CreateLocation
{
    public function __construct(
        public string $code,
        public ?string $description = null,
    ) {
    }
}
