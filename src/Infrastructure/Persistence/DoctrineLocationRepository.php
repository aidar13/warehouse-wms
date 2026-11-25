<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\Location;
use App\Domain\Repository\LocationRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineLocationRepository implements LocationRepositoryInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function add(Location $location): void
    {
        $this->em->persist($location);
    }

    public function findByCode(string $code): ?Location
    {
        return $this->em->getRepository(Location::class)->findOneBy(['code' => $code]);
    }
}
