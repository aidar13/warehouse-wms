<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\CreateProduct;
use App\Domain\Entity\Product;
use App\Domain\Exception\DuplicateEntity;
use App\Domain\Repository\ProductRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class CreateProductHandler
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function __invoke(CreateProduct $command): Product
    {
        if ($this->products->findBySku($command->sku) !== null) {
            throw DuplicateEntity::make('Product', $command->sku);
        }

        $product = new Product($command->sku, $command->name, $command->reorderLevel);
        $this->products->add($product);

        return $product;
    }
}
