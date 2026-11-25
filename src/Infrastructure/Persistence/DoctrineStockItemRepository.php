<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use App\Domain\Repository\StockItemRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineStockItemRepository implements StockItemRepositoryInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function add(StockItem $item): void
    {
        $this->em->persist($item);
    }

    public function find(Product $product, Location $location): ?StockItem
    {
        return $this->em->getRepository(StockItem::class)->findOneBy(['product' => $product, 'location' => $location]);
    }

    public function findByProduct(Product $product): array
    {
        /** @var list<StockItem> $items */
        $items = $this->em->createQueryBuilder()
            ->select('s', 'l')
            ->from(StockItem::class, 's')
            ->join('s.location', 'l')
            ->where('s.product = :product')
            ->andWhere('s.quantity > 0')
            ->orderBy('l.code')
            ->setParameter('product', $product->getId())
            ->getQuery()
            ->getResult();

        return $items;
    }

    public function totalQuantity(Product $product): int
    {
        // Pending (not yet flushed) changes must be visible to the query.
        $this->em->flush();

        return (int) $this->em->createQueryBuilder()
            ->select('COALESCE(SUM(s.quantity), 0)')
            ->from(StockItem::class, 's')
            ->where('s.product = :product')
            ->setParameter('product', $product->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }
}
