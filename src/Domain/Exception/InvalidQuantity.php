<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class InvalidQuantity extends DomainException
{
    public function __construct()
    {
        parent::__construct('Quantity must be a positive integer.');
    }

    public function httpStatus(): int
    {
        return 422;
    }
}
