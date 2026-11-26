<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\MovementType;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Immutable ledger row: every change of stock leaves exactly one of these. */
#[ORM\Entity]
#[ORM\Table(name: 'stock_movements')]
#[ORM\Index(columns: ['occurred_at'])]
class StockMovement
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column]
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        #[ORM\Column(enumType: MovementType::class, length: 16)]
        private MovementType $type,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Product $product,
        #[ORM\Column]
        private int $quantity,
        #[ORM\ManyToOne]
        private ?Location $fromLocation = null,
        #[ORM\ManyToOne]
        private ?Location $toLocation = null,
        #[ORM\Column(length: 128, nullable: true)]
        private ?string $reference = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        $this->id         = Uuid::v7();
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getType(): MovementType
    {
        return $this->type;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getFromLocation(): ?Location
    {
        return $this->fromLocation;
    }

    public function getToLocation(): ?Location
    {
        return $this->toLocation;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
