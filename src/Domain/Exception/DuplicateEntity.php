<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class DuplicateEntity extends DomainException
{
    public static function make(string $what, string $key): self
    {
        return new self("{$what} '{$key}' already exists.");
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
