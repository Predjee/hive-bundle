<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * One article number held by a product or one of its variants; the key makes the database refuse it twice, over
 * products and variants alike. Changed through its product.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_skus')]
final class SkuClaim
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: Sku::MAX_LENGTH)]
        private string $sku,
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'skuClaims')]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(name: 'owner_id', length: 36)]
        private string $ownerId,
    ) {
    }

    public function handTo(string $ownerId): void
    {
        $this->ownerId = $ownerId;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getOwnerId(): string
    {
        return $this->ownerId;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }
}
