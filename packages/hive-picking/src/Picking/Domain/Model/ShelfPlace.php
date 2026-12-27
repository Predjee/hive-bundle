<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Where a product or variant lies: `A-03-2`, as the shelves are marked.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_picking_shelf_places')]
#[ORM\Index(name: 'hive_picking_shelf_places_product', columns: ['product_id'])]
final class ShelfPlace
{
    public const int MAX_LENGTH = 50;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'place', length: self::MAX_LENGTH)]
        private string $place,
    ) {
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getPlace(): string
    {
        return $this->place;
    }

    public function moveTo(string $place): void
    {
        $this->place = $place;
    }
}
