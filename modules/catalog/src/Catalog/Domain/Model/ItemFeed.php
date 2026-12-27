<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Which other system keeps a field of a sellable item up to date, such as its stock or price.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_item_feeds')]
#[ORM\Index(name: 'hive_catalog_item_feeds_source', columns: ['source', 'field'])]
final class ItemFeed
{
    public const int MAX_SOURCE = 64;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Id]
        #[ORM\Column(name: 'field', length: 64)]
        private string $field,
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(name: 'source', length: self::MAX_SOURCE)]
        private string $source,
    ) {
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getField(): string
    {
        return $this->field;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function follow(string $source): void
    {
        $this->source = $source;
    }
}
