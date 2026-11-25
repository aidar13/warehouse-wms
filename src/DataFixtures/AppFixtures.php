<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $products = [
            new Product('PALLET-EUR', 'Euro pallet 1200x800', 50),
            new Product('BOX-M', 'Cardboard box M', 200),
            new Product('WRAP-FILM', 'Stretch film roll', 20),
        ];
        $locations = [
            new Location('A-01-01', 'Pallets, rack A'),
            new Location('A-01-02', 'Pallets, rack A'),
            new Location('B-02-01', 'Packaging, rack B'),
        ];

        foreach ([...$products, ...$locations] as $entity) {
            $manager->persist($entity);
        }

        // [product index, location index, quantity]
        foreach ([[0, 0, 40], [0, 1, 25], [1, 2, 500], [2, 2, 12]] as [$p, $l, $qty]) {
            $item = new StockItem($products[$p], $locations[$l]);
            $item->increase($qty);
            $manager->persist($item);
        }

        $manager->flush();
    }
}
