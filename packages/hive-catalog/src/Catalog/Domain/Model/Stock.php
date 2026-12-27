<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * How many units of a sellable item are on hand: the product when it has no variants, else one of its variants. An item
 * without a stock row is not counted and always available.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_stock')]
final class Stock implements SearchedPartInterface
{
    #[ORM\Id]
    #[ORM\Column(name: 'item_id', length: 36)]
    private string $itemId;

    private function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: Variant::class)]
        #[ORM\JoinColumn(name: 'variant_id', nullable: true, onDelete: 'CASCADE')]
        private ?Variant $variant,
        #[ORM\Column(name: 'on_hand', type: Types::INTEGER)]
        private int $onHand,
    ) {
        $this->itemId = $variant?->getId() ?? $product->getId();
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function count(Product $product, ?Variant $variant, int $onHand): self
    {
        if ($product->getProductType()->hasVariants() !== ($variant instanceof Variant) || ($variant !== null && $variant->getProduct() !== $product)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.stock_per_sellable_item');
        }

        return new self($product, $variant, self::guard($onHand));
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function recount(int $onHand): void
    {
        $this->onHand = self::guard($onHand);
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    #[\Override]
    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getOnHand(): int
    {
        return $this->onHand;
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function guard(int $onHand): int
    {
        return $onHand >= 0 ? $onHand : throw CatalogRuleViolation::at('stock', 'yiggle_hive.catalog.error.stock_below_zero');
    }
}
