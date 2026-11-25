<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class EntityNotFound extends DomainException
{
    public static function product(string $sku): self
    {
        return new self("Product '{$sku}' not found.");
    }

    public static function location(string $code): self
    {
        return new self("Location '{$code}' not found.");
    }

    public function httpStatus(): int
    {
        return 404;
    }
}
