<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Location;

interface LocationRepositoryInterface
{
    public function add(Location $location): void;

    public function findByCode(string $code): ?Location;
}
