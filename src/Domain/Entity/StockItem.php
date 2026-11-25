<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\InsufficientStock;
use App\Domain\Exception\InvalidQuantity;
use Doctrine\ORM\Mapping as ORM;

/** Quantity of one product in one location. Owns the "never negative" invariant. */
#[ORM\Entity]
#[ORM\Table(name: 'stock_items')]
#[ORM\UniqueConstraint(name: 'uniq_product_location', columns: ['product_id', 'location_id'])]
class StockItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $quantity = 0;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Product $product,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Location $location,
    ) {
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getLocation(): Location
    {
        return $this->location;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function increase(int $amount): void
    {
        $this->assertPositive($amount);
        $this->quantity += $amount;
    }

    public function decrease(int $amount): void
    {
        $this->assertPositive($amount);

        if ($amount > $this->quantity) {
            throw InsufficientStock::for($this->product->getSku(), $amount, $this->quantity);
        }

        $this->quantity -= $amount;
    }

    private function assertPositive(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidQuantity();
        }
    }
}
