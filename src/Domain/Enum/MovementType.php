<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum MovementType: string
{
    case Receipt  = 'receipt';
    case Issue    = 'issue';
    case Transfer = 'transfer';
}
