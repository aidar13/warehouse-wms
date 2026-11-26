<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\StockMovement;
use App\Domain\Repository\StockMovementRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineStockMovementRepository implements StockMovementRepositoryInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(StockMovement $movement): void
    {
        $this->em->persist($movement);
    }

    public function latest(int $limit, ?string $sku = null): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('m', 'p', 'f', 't')
            ->from(StockMovement::class, 'm')
            ->join('m.product', 'p')
            ->leftJoin('m.fromLocation', 'f')
            ->leftJoin('m.toLocation', 't')
            ->orderBy('m.occurredAt', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setMaxResults($limit);

        if ($sku !== null) {
            $qb->andWhere('p.sku = :sku')->setParameter('sku', $sku);
        }

        /** @var list<StockMovement> $movements */
        $movements = $qb->getQuery()->getResult();

        return $movements;
    }
}
