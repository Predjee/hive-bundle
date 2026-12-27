<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A product in a category, at a place in its order.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_categories')]
#[ORM\Index(name: 'hive_catalog_product_category_order', columns: ['category_id', 'position'])]
final class ProductPlacement implements SearchedPartInterface
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Category::class)]
        #[ORM\JoinColumn(name: 'category_id', nullable: false, onDelete: 'CASCADE')]
        private Category $category,
        #[ORM\Column(type: Types::INTEGER)]
        private int $position,
    ) {
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    #[\Override]
    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getPosition(): int
    {
        return $this->position;
    }
}
