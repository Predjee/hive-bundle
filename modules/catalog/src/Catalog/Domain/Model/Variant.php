<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * One version of a product, told apart by its axis values. Changed through its product.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_variants')]
#[ORM\UniqueConstraint(name: 'hive_catalog_variant_axes', columns: ['product_id', 'axis_key'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_variant_external', columns: ['external_id'])]
final class Variant implements SearchedPartInterface
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(length: Sku::MAX_LENGTH, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $enabled = true;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'changed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $changedAt;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'variants')]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(name: 'axis_key', length: 255)]
        private string $axisKey,
        \DateTimeImmutable $now,
        ?string $id = null,
    ) {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->createdAt = $this->changedAt = $now;
    }

    public function identify(?Sku $sku, ?string $externalId): void
    {
        $this->sku = $sku?->value;
        $this->externalId = ExternalId::normalise($externalId);
    }

    public function enable(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    public function reaxis(string $axisKey): void
    {
        $this->axisKey = $axisKey;
    }

    public function touch(\DateTimeImmutable $now): void
    {
        $this->changedAt = $now;
    }

    public function getId(): string
    {
        return $this->id;
    }

    #[\Override]
    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getAxisKey(): string
    {
        return $this->axisKey;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }
}
