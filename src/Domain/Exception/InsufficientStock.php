<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class InsufficientStock extends DomainException
{
    public static function for(string $sku, int $requested, int $available): self
    {
        return new self("Insufficient stock of {$sku}: requested {$requested}, available {$available}.");
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
