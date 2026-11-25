<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/** Base class of business-rule violations; carries the HTTP status the API should answer with. */
abstract class DomainException extends \DomainException
{
    abstract public function httpStatus(): int;
}
