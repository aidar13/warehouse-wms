<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 64, unique: true)]
        private string $sku,
        #[ORM\Column(length: 255)]
        private string $name,
        /** Total quantity below which a low-stock alert is raised (0 disables it). */
        #[ORM\Column(options: ['default' => 0])]
        private int $reorderLevel = 0,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getReorderLevel(): int
    {
        return $this->reorderLevel;
    }

    public function isBelowReorderLevel(int $total): bool
    {
        return $this->reorderLevel > 0 && $total < $this->reorderLevel;
    }
}
