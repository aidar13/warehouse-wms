<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Entity\Location;
use App\Domain\Entity\Product;
use App\Domain\Entity\StockItem;
use App\Domain\Exception\InsufficientStock;
use App\Domain\Exception\InvalidQuantity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StockItemTest extends TestCase
{
    private function item(int $quantity = 0): StockItem
    {
        $item = new StockItem(new Product('BOX-M', 'Box'), new Location('A-01-01'));
        if ($quantity > 0) {
            $item->increase($quantity);
        }

        return $item;
    }

    public function testIncreaseAndDecrease(): void
    {
        $item = $this->item(10);
        $item->decrease(4);

        $this->assertSame(6, $item->getQuantity());
    }

    public function testCannotGoNegative(): void
    {
        $this->expectException(InsufficientStock::class);
        $this->expectExceptionMessage('requested 11, available 10');

        $this->item(10)->decrease(11);
    }

    #[DataProvider('invalidAmounts')]
    public function testRejectsNonPositiveAmounts(int $amount): void
    {
        $this->expectException(InvalidQuantity::class);

        $this->item(5)->increase($amount);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidAmounts(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-3];
    }
}
