<?php

declare(strict_types=1);

namespace App\Domain\Event;

/** Published after any change of a product's stock; consumed asynchronously. */
final readonly class StockLevelChangedEvent
{
    public function __construct(public string $sku)
    {
    }
}
