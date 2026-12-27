<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * When another system last named a product, and what it said then, so a run skips what did not change. Kept apart from
 * the product: being seen again is no change of it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_syncs')]
final class ProductSync
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(length: 64)]
        private string $checksum,
        #[ORM\Column(name: 'seen_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $seenAt,
    ) {
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function says(string $checksum): bool
    {
        return $this->checksum === $checksum;
    }

    public function record(string $checksum, \DateTimeImmutable $now): void
    {
        $this->checksum = $checksum;
        $this->seenAt = $now;
    }

    public function see(\DateTimeImmutable $now): void
    {
        $this->seenAt = $now;
    }

    public function getSeenAt(): \DateTimeImmutable
    {
        return $this->seenAt;
    }
}
